<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GitHubReleaseClient
{
    public function latest(): array
    {
        $repository = (string) config('services.rzkstore.repository');
        if (! preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repository)) {
            throw new RuntimeException('Repositório GitHub não configurado.');
        }
        $response = Http::acceptJson()->withHeaders([
            'X-GitHub-Api-Version' => '2022-11-28',
            'User-Agent' => 'RZKStore-Updater',
        ])->when(config('services.rzkstore.token'), fn ($request, $token) => $request->withToken($token))
            ->timeout(15)->get("https://api.github.com/repos/{$repository}/releases/latest");
        if (! $response->successful()) throw new RuntimeException('Não foi possível consultar a Release do GitHub (HTTP ' . $response->status() . ').');
        $release = $response->json();
        if (! is_array($release) || ! is_string($release['tag_name'] ?? null) || ! is_array($release['assets'] ?? null)) {
            throw new RuntimeException('Resposta de Release GitHub inválida.');
        }
        $assets = collect($release['assets'])->keyBy('name');
        $manifestAsset = $assets->get('rzkstore.manifest.json');
        $signatureAsset = $assets->get('rzkstore.manifest.json.sig');
        $manifestUrl = $manifestAsset['browser_download_url'] ?? null;
        $signatureUrl = $signatureAsset['browser_download_url'] ?? null;
        if (! is_string($manifestUrl) || ! is_string($signatureUrl)) throw new RuntimeException('A Release não publicou manifesto e assinatura exigidos.');
        foreach ([$manifestUrl, $signatureUrl] as $assetUrl) {
            if (parse_url($assetUrl, PHP_URL_SCHEME) !== 'https' || parse_url($assetUrl, PHP_URL_HOST) !== 'github.com') {
                throw new RuntimeException('URL de asset GitHub inválida.');
            }
        }
        $headers = ['User-Agent' => 'RZKStore-Updater'];
        if ($token = config('services.rzkstore.token')) $headers['Authorization'] = 'Bearer ' . $token;
        $manifestResponse = Http::withHeaders($headers)->timeout(15)->get($manifestUrl);
        $signatureResponse = Http::withHeaders($headers)->timeout(15)->get($signatureUrl);
        if (! $manifestResponse->successful() || ! $signatureResponse->successful()) throw new RuntimeException('Não foi possível baixar o manifesto ou a assinatura.');
        $manifest = $manifestResponse->json();
        $signature = trim($signatureResponse->body());
        if (! is_array($manifest) || ($manifest['version'] ?? null) !== ltrim($release['tag_name'], 'v')) throw new RuntimeException('A versão do manifesto não corresponde à tag da Release.');
        return ['release' => $release, 'manifest' => $manifest, 'signature' => $signature];
    }
}
