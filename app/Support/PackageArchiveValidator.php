<?php

namespace App\Support;

final class PackageArchiveValidator
{
    private const MAX_ENTRIES = 25000;

    private const MAX_UNCOMPRESSED_BYTES = 536870912; // 512 MiB

    private const MAX_PATH_BYTES = 240;

    public function errorFor(string $zipPath): ?string
    {
        if (! extension_loaded('zip')) {
            return 'A extensão ZIP do PHP não está disponível.';
        }

        $archive = new \ZipArchive();
        if ($archive->open($zipPath) !== true) {
            return 'O arquivo enviado não é um ZIP válido.';
        }

        try {
            if ($archive->numFiles < 1) {
                return 'O ZIP está vazio.';
            }
            if ($archive->numFiles > self::MAX_ENTRIES) {
                return 'O ZIP contém arquivos demais.';
            }

            $totalSize = 0;
            $paths = [];
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $stat = $archive->statIndex($index);
                $name = is_array($stat) ? ($stat['name'] ?? null) : null;
                if (! is_string($name) || ! $this->isSafePath($name)) {
                    return 'O ZIP contém um caminho de arquivo inválido.';
                }

                $normalized = rtrim($name, '/');
                if (isset($paths[$normalized])) {
                    return 'O ZIP contém caminhos duplicados.';
                }
                $paths[$normalized] = true;

                $size = (int) ($stat['size'] ?? 0);
                if ($size < 0 || $size > self::MAX_UNCOMPRESSED_BYTES - $totalSize) {
                    return 'O conteúdo descompactado do ZIP excede 512 MiB.';
                }
                $totalSize += $size;

                if ($archive->getExternalAttributesIndex($index, $operatingSystem, $attributes)
                    && $operatingSystem === \ZipArchive::OPSYS_UNIX
                    && (($attributes >> 16) & 0170000) === 0120000) {
                    return 'O ZIP contém links simbólicos, que não são permitidos.';
                }
            }

            return null;
        } finally {
            $archive->close();
        }
    }

    private function isSafePath(string $path): bool
    {
        if ($path === '' || strlen($path) > self::MAX_PATH_BYTES || str_contains($path, "\0")
            || str_contains($path, '\\') || str_starts_with($path, '/')
            || preg_match('/^[a-zA-Z]:/', $path)) {
            return false;
        }

        $segments = explode('/', rtrim($path, '/'));
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
