<?php

namespace App\Support;

use App\Models\UpdateRun;
use RuntimeException;
use Throwable;

final class ReleaseSimulationProcessor
{
    public function processNext(): ?UpdateRun
    {
        $storage = storage_path('app');
        $lock = @fopen($storage . DIRECTORY_SEPARATOR . 'rzkstore-update.lock', 'c+');
        if (! is_resource($lock) || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return null;
        }

        try {
            $run = UpdateRun::query()->where('target_type', 'simulation')->where('status', 'queued')->orderBy('id')->first();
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
        try {
            @set_time_limit(0);
            $candidate = app(GitHubReleaseClient::class)->latest();
            $verifier = app(ReleaseManifest::class);
            $download = app(ReleasePackageDownloader::class)->downloadVerified(
                $candidate,
                $verifier,
                fn (string $stage) => $run->update(['stage' => $stage]),
            );
            $packagePath = $download['path'];
            $manifest = $download['manifest'];

            $archiveError = app(PackageArchiveValidator::class)->errorFor($packagePath);
            if ($archiveError !== null) throw new RuntimeException($archiveError);

            $installed = $this->installedVersion();
            $target = (string) ($manifest['version'] ?? '');
            if ($target === '' || ! version_compare($target, $installed, '>=')) {
                throw new RuntimeException('A Release encontrada é mais antiga que a versão instalada.');
            }

            $run->update([
                'from_version' => $installed,
                'to_version' => $target,
                'package_sha256' => $manifest['sha256'],
                'stage' => 'inspecting_package',
            ]);
            app(ReleaseInstaller::class)->validatePackage($packagePath, $manifest);
            $run->update([
                'status' => 'success',
                'stage' => 'simulation_passed',
                'failure_summary' => null,
                'finished_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $run->update([
                'status' => 'failed',
                'stage' => 'simulation_failed',
                'failure_summary' => mb_substr($exception->getMessage(), 0, 2000),
                'finished_at' => now(),
            ]);
        } finally {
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
