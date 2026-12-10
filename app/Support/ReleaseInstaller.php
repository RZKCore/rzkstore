<?php

namespace App\Support;

use Closure;
use RuntimeException;
use ZipArchive;

final class ReleaseInstaller
{
    private const MAX_FILES = 25000;

    public function __construct(private ?string $applicationRoot = null, private ?string $privateStorage = null)
    {
        $this->applicationRoot ??= base_path();
        $this->privateStorage ??= storage_path('app');
    }

    public function install(string $zipPath, array $manifest, Closure $afterFilesApplied, string $updateRunId, ?Closure $onStage = null): array
    {
        if (! preg_match('/^[1-9][0-9]{0,18}$/', $updateRunId)) throw new RuntimeException('Identificador da atualização inválido.');
        $inspection = $this->inspectPackage($zipPath, $manifest);
        $base = $inspection['base'];
        $private = $inspection['private'];
        $archive = $inspection['archive'];
        $names = $inspection['names'];
        $files = $inspection['files'];
        $archiveOpen = true;

        $runId = 'run-' . $updateRunId;
        $stage = $private . DIRECTORY_SEPARATOR . 'update-staging' . DIRECTORY_SEPARATOR . $runId;
        $backup = $private . DIRECTORY_SEPARATOR . 'update-backups' . DIRECTORY_SEPARATOR . $runId;
        $journal = [];
        $migrationStarted = false;
        try {
            $onStage?->__invoke('preparing_backup');
            if (! mkdir($stage, 0700, true) && ! is_dir($stage)) throw new RuntimeException('Não foi possível preparar o pacote temporário.');
            if (! mkdir($backup, 0700, true) && ! is_dir($backup)) throw new RuntimeException('Não foi possível preparar o backup local.');
            $versionMarker = $private . DIRECTORY_SEPARATOR . 'rzkstore-version';
            $oldVersion = is_file($versionMarker) ? trim((string) file_get_contents($versionMarker)) : null;
            file_put_contents($backup . DIRECTORY_SEPARATOR . 'version.json', json_encode(['existed' => $oldVersion !== null, 'value' => $oldVersion], JSON_THROW_ON_ERROR), LOCK_EX);

            foreach ($files as $file) {
                $relative = $file['path'];
                $destination = $this->safeDestination($base, $relative);
                $staged = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $this->ensureDirectory(dirname($staged));
                $input = $archive->getStream($names[$file['index']]);
                if (! is_resource($input)) throw new RuntimeException('Não foi possível ler um arquivo do pacote.');
                $output = fopen($staged, 'wb');
                if (! is_resource($output)) {
                    fclose($input);
                    throw new RuntimeException('Não foi possível preparar os arquivos da atualização.');
                }
                $copied = stream_copy_to_stream($input, $output);
                fclose($input);
                fclose($output);
                if ($copied === false) throw new RuntimeException('Falha ao extrair um arquivo do pacote.');

                $existed = file_exists($destination);
                if ($existed && (! is_file($destination) || is_link($destination))) {
                    throw new RuntimeException('O destino de um arquivo da aplicação não é seguro.');
                }
                $backupPath = null;
                if ($existed) {
                    $backupPath = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    $this->ensureDirectory(dirname($backupPath));
                    if (! copy($destination, $backupPath)) throw new RuntimeException('Falha ao criar backup local dos arquivos da aplicação.');
                }
                $journal[] = ['path' => $relative, 'existed' => $existed];
            }
            $archive->close();
            $archiveOpen = false;
            if (file_put_contents($backup . DIRECTORY_SEPARATOR . 'journal.json', json_encode($journal, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
                throw new RuntimeException('Não foi possível registrar o backup privado.');
            }

            $onStage?->__invoke('applying_files');
            foreach ($files as $file) {
                $relative = $file['path'];
                $destination = $this->safeDestination($base, $relative);
                $staged = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $this->ensureDirectory(dirname($destination));
                $temporary = $destination . '.rzk-new-' . $runId;
                if (file_exists($temporary) || is_link($temporary)) throw new RuntimeException('Foi encontrado um arquivo temporário inesperado.');
                if (! copy($staged, $temporary)) throw new RuntimeException('Falha ao copiar um arquivo da atualização.');
                if (! @rename($temporary, $destination)) {
                    @unlink($temporary);
                    throw new RuntimeException('Falha ao substituir um arquivo da aplicação.');
                }
            }

            $migrationStarted = true;
            $afterFilesApplied();
            if (file_put_contents($versionMarker, (string) ($manifest['version'] ?? '') . "\n", LOCK_EX) === false) {
                throw new RuntimeException('Não foi possível registrar a versão instalada.');
            }

            return ['backup_id' => $runId, 'files' => count($files)];
        } catch (\Throwable $exception) {
            if ($archiveOpen) $archive->close();
            $rollbackErrors = $this->restore($base, $backup, $journal);
            if ($migrationStarted) {
                $detail = ' Os arquivos foram revertidos; como a migração do banco foi iniciada, restaure também o backup do banco pelo DirectAdmin.';
            } else {
                $detail = ' Os arquivos substituídos foram revertidos automaticamente.';
            }
            if ($rollbackErrors !== []) $detail .= ' A reversão automática encontrou erro em: ' . implode(', ', $rollbackErrors) . '.';
            throw new RuntimeException($exception->getMessage() . $detail, 0, $exception);
        } finally {
            $this->removeTree($stage);
        }
    }

    public function validatePackage(string $zipPath, array $manifest): array
    {
        $inspection = $this->inspectPackage($zipPath, $manifest);
        $inspection['archive']->close();
        unset($inspection['archive'], $inspection['base'], $inspection['private'], $inspection['names'], $inspection['files']);

        return $inspection;
    }

    private function inspectPackage(string $zipPath, array $manifest): array
    {
        $base = realpath($this->applicationRoot);
        $private = $this->privateStorage;
        if (! $base || ! is_dir($private) || ! is_writable($private)) {
            throw new RuntimeException('A pasta privada de atualização não está disponível.');
        }

        $archive = new ZipArchive();
        if ($archive->open($zipPath) !== true || $archive->numFiles < 1 || $archive->numFiles > self::MAX_FILES) {
            throw new RuntimeException('O pacote de atualização não é um ZIP válido ou contém arquivos demais.');
        }

        try {
            $names = [];
            $uncompressedBytes = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $stat = $archive->statIndex($index);
                $name = is_array($stat) ? ($stat['name'] ?? '') : '';
                if (! is_string($name) || $name === '' || str_contains($name, '\\') || str_starts_with($name, '/')
                    || preg_match('/^[A-Za-z]:/', $name) || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                    throw new RuntimeException('O pacote contém um caminho não permitido.');
                }
                $entryBytes = (int) ($stat['size'] ?? 0);
                if ($entryBytes < 0 || $entryBytes > 536870912 - $uncompressedBytes) {
                    throw new RuntimeException('O pacote descompactado excede o limite seguro de 512 MiB.');
                }
                $uncompressedBytes += $entryBytes;
                $names[] = $name;
            }

            $privateFreeBytes = disk_free_space($private);
            $applicationFreeBytes = disk_free_space($base);
            $freeBytes = $privateFreeBytes === false || $applicationFreeBytes === false
                ? false
                : min($privateFreeBytes, $applicationFreeBytes);
            $zipSize = filesize($zipPath);
            $requiredBytes = ($uncompressedBytes * 2) + (int) $zipSize + 16777216;
            if ($freeBytes === false || $freeBytes < $requiredBytes) {
                throw new RuntimeException('Espaço livre insuficiente para preparar os arquivos e o backup da atualização.');
            }

            $manifestNames = $manifest['files'] ?? null;
            $sortedNames = $names;
            $sortedManifestNames = is_array($manifestNames) ? $manifestNames : [];
            sort($sortedNames, SORT_STRING);
            sort($sortedManifestNames, SORT_STRING);
            if (! is_array($manifestNames) || $sortedNames !== $sortedManifestNames) {
                throw new RuntimeException('A lista de arquivos do pacote não corresponde ao manifesto assinado.');
            }

            $files = [];
            foreach ($names as $index => $name) {
                if (str_ends_with($name, '/')) continue;
                $normalized = $name;
                if ($normalized === '.env' || str_starts_with($normalized, '.env/')
                    || (str_starts_with($normalized, '.env.') && $normalized !== '.env.example')
                    || str_starts_with($normalized, 'storage/') || $normalized === 'storage'
                    || str_starts_with($normalized, 'bootstrap/cache/') || $normalized === 'bootstrap/cache'
                    || $normalized === 'database/database.sqlite'
                    || $normalized === 'public/storage' || str_starts_with($normalized, 'public/storage/')
                    || str_starts_with($normalized, 'public/uploads/') || str_starts_with($normalized, 'public/user-content/')) {
                    continue;
                }
                $destination = $this->safeDestination($base, $normalized);
                if (file_exists($destination) && (! is_file($destination) || is_link($destination))) {
                    throw new RuntimeException('O destino de um arquivo da aplicação não é seguro.');
                }
                $files[] = ['index' => $index, 'path' => $normalized];
            }

            foreach (['artisan', 'bootstrap/app.php', 'public/index.php', 'vendor/autoload.php'] as $required) {
                if (! in_array($required, array_column($files, 'path'), true)) {
                    throw new RuntimeException('O pacote não contém os arquivos essenciais do RZKStore.');
                }
            }

            return [
                'base' => $base,
                'private' => $private,
                'archive' => $archive,
                'names' => $names,
                'files' => $files,
                'file_count' => count($files),
                'package_bytes' => $zipSize,
                'uncompressed_bytes' => $uncompressedBytes,
                'free_bytes' => (int) $freeBytes,
                'required_bytes' => $requiredBytes,
            ];
        } catch (\Throwable $exception) {
            $archive->close();
            throw $exception;
        }
    }

    public function rollback(string $updateRunId): array
    {
        $state = $this->rollbackState($updateRunId);
        $base = $state['base'];
        $backup = $state['backup'];
        $journal = $state['journal'];
        $version = $state['version'];
        $errors = $this->restore($base, $backup, $journal);
        $marker = $this->privateStorage . DIRECTORY_SEPARATOR . 'rzkstore-version';
        if ($version['existed']) {
            if (file_put_contents($marker, (string) ($version['value'] ?? '') . "\n", LOCK_EX) === false) $errors[] = 'storage/app/rzkstore-version';
        } elseif (is_file($marker) && ! @unlink($marker)) {
            $errors[] = 'storage/app/rzkstore-version';
        }
        if ($errors !== []) throw new RuntimeException('A reversão encontrou arquivos que não puderam ser restaurados: ' . implode(', ', array_unique($errors)) . '.');
        return ['restored_files' => count($journal), 'backup_id' => 'run-' . $updateRunId];
    }

    public function assertRollbackAvailable(string $updateRunId): void
    {
        $this->rollbackState($updateRunId);
    }

    private function rollbackState(string $updateRunId): array
    {
        if (! preg_match('/^[1-9][0-9]{0,18}$/', $updateRunId)) throw new RuntimeException('Identificador da atualização inválido.');
        $backup = $this->privateStorage . DIRECTORY_SEPARATOR . 'update-backups' . DIRECTORY_SEPARATOR . 'run-' . $updateRunId;
        $journalPath = $backup . DIRECTORY_SEPARATOR . 'journal.json';
        $versionPath = $backup . DIRECTORY_SEPARATOR . 'version.json';
        if (! is_file($journalPath) || ! is_file($versionPath)) throw new RuntimeException('Backup interno não encontrado ou incompleto.');
        $journal = json_decode((string) file_get_contents($journalPath), true);
        $version = json_decode((string) file_get_contents($versionPath), true);
        if (! is_array($journal) || ! array_is_list($journal) || $journal === []
            || ! is_array($version) || ! is_bool($version['existed'] ?? null)
            || ($version['existed'] && ! is_string($version['value'] ?? null))) {
            throw new RuntimeException('O registro do backup interno está inválido.');
        }
        $base = realpath($this->applicationRoot);
        if (! $base) throw new RuntimeException('A raiz da aplicação não está disponível.');

        $seen = [];
        foreach ($journal as $entry) {
            $relative = is_array($entry) ? ($entry['path'] ?? null) : null;
            if (! is_array($entry) || ! is_string($relative) || $relative === '' || str_contains($relative, '\\')
                || str_contains($relative, "\0")
                || str_starts_with($relative, '/') || preg_match('/^[A-Za-z]:/', $relative)
                || preg_match('#(^|/)\.\.(/|$)#', $relative) || ! is_bool($entry['existed'] ?? null)
                || isset($seen[$relative])) {
                throw new RuntimeException('O registro do backup interno está inválido.');
            }
            foreach (explode('/', $relative) as $segment) {
                if ($segment === '' || $segment === '.') {
                    throw new RuntimeException('O registro do backup interno está inválido.');
                }
            }
            $seen[$relative] = true;
            $this->safeDestination($base, $relative);
            if ($entry['existed']) {
                $backupPath = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (! is_file($backupPath) || is_link($backupPath)) {
                    throw new RuntimeException('O backup interno está incompleto ou contém um caminho inválido.');
                }
            }
        }

        return ['base' => $base, 'backup' => $backup, 'journal' => $journal, 'version' => $version];
    }

    private function safeDestination(string $base, string $relative): string
    {
        $destination = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $cursor = $base;
        foreach (explode('/', $relative) as $segment) {
            $cursor .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($cursor)) throw new RuntimeException('O destino de atualização atravessa um link simbólico.');
        }
        return $destination;
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar uma pasta da atualização.');
        }
    }

    private function restore(string $base, string $backupRoot, array $journal): array
    {
        $errors = [];
        foreach (array_reverse($journal) as $entry) {
            try {
                $relative = $entry['path'] ?? null;
                if (! is_string($relative) || $relative === '' || str_contains($relative, '\\')
                    || str_starts_with($relative, '/') || preg_match('/^[A-Za-z]:/', $relative)
                    || preg_match('#(^|/)\.\.(/|$)#', $relative) || ! is_bool($entry['existed'] ?? null)) {
                    $errors[] = 'journal';
                    continue;
                }
                $destination = $this->safeDestination($base, $relative);
                if ($entry['existed']) {
                    $backupPath = $backupRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    if (! is_file($backupPath)) {
                        $errors[] = $entry['path'];
                        continue;
                    }
                    $this->ensureDirectory(dirname($destination));
                    if (! copy($backupPath, $destination)) $errors[] = $entry['path'];
                } elseif (is_file($destination) && ! @unlink($destination)) {
                    $errors[] = $entry['path'];
                }
            } catch (\Throwable) {
                $errors[] = $entry['path'];
            }
        }
        return array_values(array_unique($errors));
    }

    private function removeTree(string $directory): void
    {
        if (! is_dir($directory)) return;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        @rmdir($directory);
    }
}
