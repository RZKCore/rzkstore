<?php

namespace App\Support;

use App\Models\UpdateRun;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;

final class ScriptUpdateProcessor
{
    public function processNext(): ?UpdateRun
    {
        $storage = storage_path('app');
        $lock = fopen($storage . DIRECTORY_SEPARATOR . 'rzkstore-update.lock', 'c+');
        if (! is_resource($lock) || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return null;
        }

        try {
            $run = UpdateRun::query()->where('target_type', 'script')->where('status', 'queued')->orderBy('id')->first();
            if (! $run) return null;
            $run->update(['status' => 'running', 'stage' => 'checking_release', 'started_at' => now()]);
            return $this->process($run);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function process(UpdateRun $run): UpdateRun
    {
        $packagePath = null;
        $maintenanceEnabled = false;
        $keepMaintenance = false;
        try {
            @set_time_limit(0);
            $github = app(GitHubReleaseClient::class);
            $verifier = app(ReleaseManifest::class);
            $candidate = $github->latest();
            $download = app(ReleasePackageDownloader::class)->downloadVerified($candidate, $verifier, fn (string $stage) => $run->update(['stage' => $stage]));
            $packagePath = $download['path'];
            $manifest = $download['manifest'];
            $archiveError = app(PackageArchiveValidator::class)->errorFor($packagePath);
            if ($archiveError !== null) throw new RuntimeException($archiveError);

            $fromVersion = $this->installedVersion();
            $toVersion = (string) ($manifest['version'] ?? '');
            if ($toVersion === '' || ! version_compare($toVersion, $fromVersion, '>')) {
                throw new RuntimeException('A Release encontrada não é mais nova que a versão instalada.');
            }
            $run->update(['from_version' => $fromVersion, 'to_version' => $toVersion, 'package_sha256' => $manifest['sha256']]);

            $run->update(['stage' => 'starting_maintenance']);
            if (Artisan::call('down', ['--retry' => 60]) !== 0) throw new RuntimeException('Não foi possível ativar o modo de manutenção.');
            $maintenanceEnabled = true;
            app(ReleaseInstaller::class)->install($packagePath, $manifest, function () use ($run): void {
                $run->update(['stage' => 'clearing_caches']);
                if (Artisan::call('optimize:clear') !== 0) throw new RuntimeException('Não foi possível limpar os caches da aplicação.');
                $run->update(['stage' => 'running_migrations']);
                if (Artisan::call('migrate', ['--force' => true]) !== 0) throw new RuntimeException('As migrações do banco não foram concluídas.');
                $run->update(['stage' => 'health_check']);
                if (Artisan::call('route:list') !== 0) throw new RuntimeException('A verificação de inicialização do aplicativo falhou.');
            }, (string) $run->id, fn (string $stage) => $run->update(['stage' => $stage]));

            $run->update(['status' => 'success', 'stage' => 'completed', 'failure_summary' => null, 'finished_at' => now()]);
        } catch (Throwable $exception) {
            $keepMaintenance = str_contains($exception->getMessage(), 'a migração do banco foi iniciada');
            $run->update(['status' => 'failed', 'stage' => 'failed', 'failure_summary' => mb_substr($exception->getMessage(), 0, 2000), 'finished_at' => now()]);
        } finally {
            if ($maintenanceEnabled && ! $keepMaintenance) {
                try { Artisan::call('up'); } catch (Throwable) {}
            }
            if ($packagePath) @unlink($packagePath);
        }

        return $run->fresh();
    }

    private function installedVersion(): string
    {
        $marker = storage_path('app/rzkstore-version');
        $version = is_file($marker) ? trim((string) file_get_contents($marker)) : '';
        return $version !== '' ? $version : (string) config('services.rzkstore.version', '0.1.0-dev');
    }
}
