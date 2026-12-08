<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseEvent;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LicenseController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate_license,check_license,deactivate_license'],
            'license' => ['required', 'string', 'max:190'],
            'product' => ['nullable', 'alpha_dash:ascii', 'max:100'],
            'url' => ['required', 'string', 'max:2048'],
        ]);
        $action = $data['action'];
        $site = $this->normalizeSite($data['url']);
        if (! $site) {
            return $this->privateJson(['license' => 'invalid', 'error' => 'invalid_site'], 400);
        }
        $slug = $data['product'] ?? 'dooplay';
        $product = Product::where('license_product_slug', $slug)->where('status', 'active')->first();
        $license = $product ? License::where('product_id', $product->id)->where('key_hash', hash('sha256', $data['license']))->first() : null;
        if (! $license || ! $this->isValid($license)) {
            $this->logEvent($license, $action, $site, 'invalid');
            return $this->privateJson(['license' => 'invalid', 'error' => 'license_invalid', 'site_count' => 0]);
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
                if ($locked->activations()->count() >= $locked->activation_limit) return 'no_activations_left';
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

        return $this->privateJson([
            'license' => $result === 'valid' ? 'valid' : 'invalid',
            'error' => in_array($result, ['valid', 'deactivated'], true) ? null : $result,
            'product' => $slug,
            'site_count' => $license->activations()->count(),
            'license_limit' => $license->activation_limit,
            'expires' => $license->expires_at?->toIso8601String() ?? 'lifetime',
        ], $result === 'no_activations_left' ? 409 : 200);
    }

    private function isValid(License $license): bool
    {
        return $license->status === 'active'
            && (! $license->starts_at || $license->starts_at->lte(now()))
            && (! $license->expires_at || $license->expires_at->gt(now()));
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

    private function privateJson(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private');
    }
}
