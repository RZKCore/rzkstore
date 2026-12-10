<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class ReleasePackageDownloader
{
    public function downloadVerified(array $candidate, ReleaseManifest $verifier, ?Closure $onStage = null): array
    {
        $manifest = $candidate['manifest'] ?? null;
        if (! is_array($manifest)) throw new RuntimeException('Manifesto GitHub inválido.');
        if (! is_string($manifest['version'] ?? null)
            || ! preg_match('/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,63}$/', $manifest['version'])
            || ($manifest['channel'] ?? null) !== strtolower((string) config('services.rzkstore.update_channel', 'stable'))) {
            throw new RuntimeException('Versão ou canal do manifesto não corresponde à configuração da hospedagem.');
        }
        $asset = collect($candidate['release']['assets'] ?? [])->firstWhere('name', $manifest['asset'] ?? null);
        $size = (int) ($asset['size'] ?? 0);
        if (! is_array($asset) || $size < 1 || $size > 104857600) {
            throw new RuntimeException('O tamanho do pacote da Release é inválido ou excede 100 MiB.');
        }
        $assetUrl = $asset['browser_download_url'] ?? null;
        if (! is_string($assetUrl) || parse_url($assetUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($assetUrl, PHP_URL_HOST) !== 'github.com' || parse_url($assetUrl, PHP_URL_USER) !== null
            || parse_url($assetUrl, PHP_URL_PASS) !== null || parse_url($assetUrl, PHP_URL_PORT) !== null) {
            throw new RuntimeException('URL do pacote GitHub inválida.');
        }
        $path = tempnam(storage_path('app'), 'rzk-update-');
        if (! is_string($path)) throw new RuntimeException('Não foi possível criar arquivo temporário privado.');
        try {
            $onStage?->__invoke('downloading_package');
            $headers = ['User-Agent' => 'RZKStore-Updater'];
            if ($token = config('services.rzkstore.token')) $headers['Authorization'] = 'Bearer ' . $token;
            $response = Http::withHeaders($headers)->withOptions(['sink' => $path])->timeout(120)->get($assetUrl);
            clearstatcache(true, $path);
            if (! $response->successful() || ! is_file($path) || filesize($path) !== $size) {
                throw new RuntimeException('Pacote GitHub incompleto ou indisponível.');
            }
            $onStage?->__invoke('verifying_package');
            if (! $verifier->verify($manifest, (string) ($candidate['signature'] ?? ''), $path, (string) config('services.rzkstore.public_key'))) {
                throw new RuntimeException('A assinatura ou o checksum da Release não confere. Atualização bloqueada.');
            }
            $onStage?->__invoke('package_verified');
            return ['path' => $path, 'manifest' => $manifest];
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }
    }
}
