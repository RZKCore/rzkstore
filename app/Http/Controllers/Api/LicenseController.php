<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseEvent;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class LicenseController extends Controller
{
    public function handle(Request $request): mixed
    {
        // Legacy WordPress clients send edd_action; keep both names during migration.
        if (! $request->has('action') && $request->has('edd_action')) {
            $request->merge(['action' => $request->input('edd_action')]);
        }
        $data = $request->validate([
            'action' => ['required', 'in:activate_license,check_license,deactivate_license,get_version,download_package,get_companion_version,download_companion_package'],
            'license' => ['required', 'string', 'max:190'],
            'product' => ['nullable', 'alpha_dash:ascii', 'max:100'],
            'channel' => ['nullable', 'in:stable,rc'],
            'current_version' => ['nullable', 'string', 'max:64'],
            'url' => ['required', 'string', 'max:2048'],
        ]);
        $action = $data['action'];
        $site = $this->normalizeSite($data['url']);
        if (! $site) {
            return $this->privateJson(['license' => 'invalid', 'error' => 'invalid_site'], 400);
        }
        $slug = $data['product'] ?? 'dooplay';
        $product = Product::where('license_product_slug', $slug)->whereIn('status', ['active', 'archived'])->first();
        $license = $product ? License::where('product_id', $product->id)->where('key_hash', hash('sha256', $data['license']))->first() : null;
        if (! $license || ! $this->isValid($license)) {
            $this->logEvent($license, $action, $site, 'invalid');
            return $this->privateJson(['license' => 'invalid', 'error' => 'license_invalid', 'site_count' => 0]);
        }

        if (in_array($action, ['get_companion_version', 'download_companion_package'], true)) {
            if ($slug !== 'dooplay' || ! $license->activations()->where('site_hash', hash('sha256', $site['host']))->exists()) {
                $this->logEvent($license, $action, $site, 'site_not_activated');
                return $this->privateJson(['error' => 'invalid_license'], 403);
            }
            $release = $this->companionRelease();
            if ($release instanceof JsonResponse) return $release;
            if ($action === 'get_companion_version') {
                $this->logEvent($license, $action, $site, 'valid');
                return $this->privateJson([
                    'name' => 'RZK Dooplay Companion',
                    'slug' => 'rzk-dooplay-companion',
                    'version' => $release['version'],
                    'prerelease' => $release['prerelease'],
                    'requires' => '6.0',
                    'requires_php' => '7.4',
                    'tested' => $release['version'],
                    'sha256' => $release['sha256'],
                    'sections' => ['description' => 'Companion oficial para licença e atualizações do Dooplay.'],
                ]);
            }
            $assetUrl = $release['asset_url'];
            if (parse_url($assetUrl, PHP_URL_SCHEME) !== 'https' || parse_url($assetUrl, PHP_URL_HOST) !== 'api.github.com') {
                return $this->privateJson(['error' => 'companion_unavailable'], 503);
            }
            $headers = ['Accept' => 'application/octet-stream', 'User-Agent' => 'RZKStore-Companion'];
            if ($token = config('services.rzkstore.companion_token')) $headers['Authorization'] = 'Bearer ' . $token;
            $response = \Illuminate\Support\Facades\Http::withHeaders($headers)->timeout(120)->get($assetUrl);
            if (! $response->successful() || strlen($response->body()) < 1 || strlen($response->body()) > 104857600 || ! hash_equals($release['sha256'], hash('sha256', $response->body()))) {
                $this->logEvent($license, $action, $site, 'integrity_failed');
                return $this->privateJson(['error' => 'companion_integrity_failed'], 502);
            }
            $this->logEvent($license, $action, $site, 'valid');
            return response($response->body(), 200, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="rzk-dooplay-companion-' . $release['version'] . '.zip"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (in_array($action, ['get_version', 'download_package'], true)) {
            $siteHash = hash('sha256', $site['host']);
            $activation = $license->activations()->where('site_hash', $siteHash)->first();
            if (! $activation) {
                $this->logEvent($license, $action, $site, 'site_not_activated');
                return $this->privateJson(['error' => 'site_not_activated'], 403);
            }
            $channel = $data['channel'] ?? 'stable';
            $releases = ProductRelease::where('product_id', $product->id)
                ->where('channel', $channel)->whereNotNull('published_at')->get();
            $currentVersion = $data['current_version'] ?? null;
            $release = $releases
                ->filter(fn (ProductRelease $candidate): bool => ! $currentVersion || version_compare($candidate->version, $currentVersion, '>'))
                ->sort(fn (ProductRelease $left, ProductRelease $right): int => version_compare($left->version, $right->version))
                ->first();
            if (! $release) {
                $release = $this->syncLatestFromGitHub($product, $slug, $channel, $currentVersion);
            }
            if (! $release) return $this->privateJson(['error' => 'release_not_found'], 404);
            if ($action === 'get_version') {
                $packageUrl = URL::temporarySignedRoute('api.legacy-package.download', now()->addDays(30), [
                    'product' => $slug,
                    'license_id' => $license->id,
                    'site_hash' => $siteHash,
                    'release_id' => $release->id,
                ]);
                $this->logEvent($license, $action, $site, 'available');
                return $this->privateJson([
                    'new_version' => $release->version,
                    'url' => '',
                    'package' => $packageUrl,
                    'sha256' => $release->sha256,
                    'changelog' => $release->release_notes ?? '',
                    'sections' => ['changelog' => nl2br(e($release->release_notes ?? ''))],
                ]);
            }
            abort_unless($release->package_path && Storage::disk($release->package_disk)->exists($release->package_path), 404, 'package_not_found');
            $path = Storage::disk($release->package_disk)->path($release->package_path);
            abort_unless(hash_equals((string) $release->sha256, hash_file('sha256', $path)), 410, 'package_integrity_failed');
            $this->logEvent($license, $action, $site, 'valid');
            $download = response()->download($path, $product->slug . '-' . $release->version . '.zip', [
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]);
            $download->headers->set('Cache-Control', 'no-store, private');
            return $download;
        }

        $siteHash = hash('sha256', $site['host']);
        $activation = $license->activations()->where('site_hash', $siteHash)->first();
        if ($action === 'activate_license') {
            $result = DB::transaction(function () use ($license, $site, $siteHash, $activation): string {
                $locked = License::whereKey($license->id)->lockForUpdate()->first();
                if (! $locked || ! $this->isValid($locked)) return 'invalid';
                $existing = $locked->activations()->where('site_hash', $siteHash)->first();
                if ($existing) {
                    $existing->update(['last_checked_at' => now(), 'site_host' => $site['host'], 'environment' => $site['environment']]);
                    return 'valid';
                }
                if ($locked->activation_limit > 0 && $locked->activations()->count() >= $locked->activation_limit) return 'no_activations_left';
                $locked->activations()->create(['site_hash' => $siteHash, 'site_host' => $site['host'], 'environment' => $site['environment'], 'activated_at' => now(), 'last_checked_at' => now()]);
                return 'valid';
            }, 3);
            $this->logEvent($license, $action, $site, $result);
        } elseif ($action === 'deactivate_license') {
            if ($activation) $activation->delete();
            $result = 'deactivated';
            $this->logEvent($license, $action, $site, $result);
        } else {
            $result = $activation ? 'valid' : 'site_not_activated';
            if ($activation) $activation->update(['last_checked_at' => now()]);
            $this->logEvent($license, $action, $site, $result);
        }

        $response = [
            'license' => match ($result) { 'valid' => 'valid', 'deactivated' => 'deactivated', default => 'invalid' },
            'expires' => $license->expires_at?->toIso8601String() ?? 'lifetime',
            'site_count' => $license->activations()->count(),
            'license_limit' => $license->activation_limit,
        ];
        if (! in_array($result, ['valid', 'deactivated'], true)) $response['error'] = $result;
        if ($action === 'check_license') {
            $response['activations_left'] = $license->activation_limit === 0 ? 'unlimited' : max(0, $license->activation_limit - $response['site_count']);
            $response['customer_name'] = $license->customer_name ?: 'RZK Store';
            $response['customer_email'] = $license->customer_email ?: 'suporte@rzkstore.com';
            $response['payment_id'] = '#' . $license->id;
        }
        return $this->privateJson($response, $result === 'no_activations_left' ? 200 : 200);
    }

    private function isValid(License $license): bool
    {
        return $license->status === 'active'
            && (! $license->starts_at || $license->starts_at->lte(now()))
            && (! $license->expires_at || $license->expires_at->gt(now()));
    }

    public function downloadLegacyPackage(Request $request): HttpFoundationResponse
    {
        if (! URL::hasValidSignature($request)) {
            return $this->privateJson(['error' => 'download_link_invalid_or_expired'], 403);
        }

        $data = $request->validate([
            'product' => ['required', 'alpha_dash:ascii', 'max:100'],
            'license_id' => ['required', 'integer', 'min:1'],
            'site_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'release_id' => ['required', 'integer', 'min:1'],
        ]);
        $product = Product::where('license_product_slug', $data['product'])->whereIn('status', ['active', 'archived'])->first();
        $license = $product ? License::where('product_id', $product->id)->find($data['license_id']) : null;
        $activation = $license?->activations()->where('site_hash', $data['site_hash'])->first();
        if (! $license || ! $this->isValid($license) || ! $activation) {
            return $this->privateJson(['error' => 'license_or_site_not_active'], 403);
        }

        $site = ['host' => $activation->site_host, 'environment' => $activation->environment];
        $release = ProductRelease::where('id', $data['release_id'])
            ->where('product_id', $product->id)
            ->where('channel', 'stable')
            ->whereNotNull('published_at')
            ->first();
        if (! $release || ! $release->package_path || ! Storage::disk($release->package_disk)->exists($release->package_path)) {
            $this->logEvent($license, 'download_package', $site, 'release_not_found');
            return $this->privateJson(['error' => 'release_not_found'], 404);
        }

        $path = Storage::disk($release->package_disk)->path($release->package_path);
        $actualHash = is_file($path) && is_readable($path) ? hash_file('sha256', $path) : false;
        if (! is_string($actualHash) || ! hash_equals((string) $release->sha256, $actualHash)) {
            $this->logEvent($license, 'download_package', $site, 'integrity_failed');
            return $this->privateJson(['error' => 'package_integrity_failed'], 410);
        }

        $this->logEvent($license, 'download_package', $site, 'valid');
        $download = response()->download($path, $product->slug . '-' . $release->version . '.zip', [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $download->headers->set('Cache-Control', 'no-store, private');
        return $download;
    }

    private function companionRelease(): array|JsonResponse
    {
        $repository = (string) config('services.rzkstore.companion_repository', 'RZKCore/dooplay_by_rzkcore');
        if (! preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repository)) return $this->privateJson(['error' => 'companion_unavailable'], 503);
        $headers = ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'RZKStore-Companion', 'X-GitHub-Api-Version' => '2022-11-28'];
        if ($token = config('services.rzkstore.companion_token')) $headers['Authorization'] = 'Bearer ' . $token;
        $api = \Illuminate\Support\Facades\Http::withHeaders($headers)->timeout(20);
        $releaseResponse = $api->get("https://api.github.com/repos/{$repository}/releases/latest");
        if (! $releaseResponse->successful()) return $this->privateJson(['error' => 'companion_unavailable'], 503);
        $release = $releaseResponse->json();
        if (! is_array($release) || ! is_string($release['tag_name'] ?? null)) return $this->privateJson(['error' => 'companion_unavailable'], 503);
        $version = ltrim($release['tag_name'], 'v');
        if (! preg_match('/^[0-9][A-Za-z0-9._+-]{0,31}$/D', $version)) return $this->privateJson(['error' => 'companion_unavailable'], 503);
        $asset = collect($release['assets'] ?? [])->first(fn ($item) => is_array($item) && preg_match('/^rzk-dooplay-companion.*\.zip$/i', (string) ($item['name'] ?? '')));
        $assetUrl = $asset['url'] ?? null;
        if (! is_string($assetUrl) || parse_url($assetUrl, PHP_URL_SCHEME) !== 'https' || parse_url($assetUrl, PHP_URL_HOST) !== 'api.github.com' || (int) ($asset['size'] ?? 0) < 1 || (int) ($asset['size'] ?? 0) > 104857600) return $this->privateJson(['error' => 'companion_unavailable'], 503);
        $digest = strtolower((string) ($asset['digest'] ?? ''));
        $sha = preg_match('/^sha256:([a-f0-9]{64})$/', $digest, $matches) ? $matches[1] : '';
        if ($sha === '') return $this->privateJson(['error' => 'companion_checksum_missing'], 503);
        return ['version' => $version, 'prerelease' => (bool) ($release['prerelease'] ?? false), 'sha256' => $sha, 'asset_url' => $assetUrl];
    }

    private function normalizeSite(string $url): ?array
    {
        $candidate = str_contains($url, '://') ? $url : 'https://' . $url;
        if (! filter_var($candidate, FILTER_VALIDATE_URL)) return null;
        $host = strtolower(rtrim((string) parse_url($candidate, PHP_URL_HOST), '.'));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) || ! str_contains($host, '.')) return null;
        $parts = explode('.', $host);
        $environment = in_array($parts[0], ['localhost', 'staging', 'stage', 'dev', 'test'], true) ? 'staging' : 'production';
        return ['host' => $host, 'environment' => $environment];
    }

    private function logEvent(?License $license, string $action, array $site, string $result): void
    {
        LicenseEvent::create([
            'license_id' => $license?->id,
            'action' => $action,
            'site_hash' => hash('sha256', $site['host']),
            'site_host' => $site['host'],
            'result' => $result,
            'ip_hash' => request()->ip() ? hash('sha256', request()->ip()) : null,
        ]);
    }

    private function syncLatestFromGitHub(Product $product, string $slug, string $channel, ?string $currentVersion): ?ProductRelease
    {
        $repoMap = [
            'zetaflix' => 'RZKCore/zetaflix_by_rzkcore',
            'dooplay'  => 'RZKCore/dooplay',
        ];
        $repo = (string) SystemSetting::read("updates.github_repo.{$slug}", $repoMap[$slug] ?? '');
        if ($repo === '' || ! str_contains($repo, '/')) {
            return null;
        }

        $token = (string) SystemSetting::read('updates.github_token', '');
        $headers = [
            'Accept'     => 'application/vnd.github+json',
            'User-Agent' => 'RZKStore-Updater',
        ];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $response = Http::withHeaders($headers)->timeout(15)->get("https://api.github.com/repos/{$repo}/releases", [
            'per_page' => 10,
        ]);
        if (! $response->successful()) {
            return null;
        }

        $wantPrerelease = ($channel === 'rc');
        $matched = collect($response->json())->first(function (array $item) use ($wantPrerelease, $currentVersion): bool {
            if (! empty($item['draft'])) return false;
            if ((bool) ($item['prerelease'] ?? false) !== $wantPrerelease) return false;
            $ver = ltrim((string) ($item['tag_name'] ?? ''), 'vV');
            if ($ver === '') return false;
            return ! $currentVersion || version_compare($ver, $currentVersion, '>');
        });

        if (! $matched) {
            return null;
        }

        $version = ltrim((string) $matched['tag_name'], 'vV');
        $zipAsset = collect($matched['assets'] ?? [])->first(
            fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.zip')
        );
        if (! $zipAsset || empty($zipAsset['browser_download_url'])) {
            return null;
        }

        $download = Http::withHeaders($headers)->timeout(60)->get((string) $zipAsset['browser_download_url']);
        if (! $download->successful()) {
            return null;
        }

        $disk = 'local';
        $relativePath = "releases/{$slug}/{$slug}-{$version}.zip";
        Storage::disk($disk)->put($relativePath, $download->body());
        $sha256 = hash_file('sha256', Storage::disk($disk)->path($relativePath));

        return ProductRelease::updateOrCreate(
            [
                'product_id' => $product->id,
                'version'    => $version,
                'channel'    => $channel,
            ],
            [
                'package_disk'  => $disk,
                'package_path'  => $relativePath,
                'sha256'        => $sha256,
                'release_notes' => (string) ($matched['body'] ?? ''),
                'published_at'  => now(),
            ]
        );
    }

    private function privateJson(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private');
    }
}
