<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReleaseController extends Controller
{
    public function latest(Request $request, string $productSlug): JsonResponse
    {
        $input = $request->validate([
            'license' => ['required', 'string', 'max:190'],
            'site' => ['required', 'url:http,https', 'max:2048'],
            'channel' => ['sometimes', 'in:stable,rc,beta,alpha'],
            'current_version' => ['sometimes', 'string', 'max:64'],
        ]);
        $product = Product::where('license_product_slug', $productSlug)->whereIn('status', ['active', 'archived'])->first();
        $license = $product ? License::where('product_id', $product->id)
            ->where('key_hash', hash('sha256', $input['license']))
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first() : null;

        if (! $license) {
            return response()->json(['error' => 'license_invalid'], 403)->header('Cache-Control', 'no-store, private');
        }

        $siteHost = strtolower((string) parse_url($input['site'], PHP_URL_HOST));
        if (! $license->activations()->where('site_hash', hash('sha256', $siteHost))->exists()) {
            return response()->json(['error' => 'site_not_activated'], 403)->header('Cache-Control', 'no-store, private');
        }

        $releases = $product->releases()->where('channel', $input['channel'] ?? 'stable')
            ->whereNotNull('published_at')->get();
        $currentVersion = $input['current_version'] ?? null;
        $release = $releases
            ->filter(fn ($candidate): bool => ! $currentVersion || version_compare($candidate->version, $currentVersion, '>'))
            ->sort(fn ($left, $right): int => version_compare($left->version, $right->version))
            ->first();
        if (! $release) {
            return response()->json(['error' => 'release_not_found'], 404)->header('Cache-Control', 'no-store, private');
        }

        return response()->json([
            'product' => $product->license_product_slug,
            'version' => $release->version,
            'channel' => $release->channel,
            'download_url' => route('api.releases.download', ['productSlug' => $productSlug, 'release' => $release->id]),
            'sha256' => $release->sha256,
            'package_size' => $release->package_size,
            'release_notes' => $release->release_notes,
            'requirements' => $release->requirements,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function download(Request $request, string $productSlug, int $release): mixed
    {
        $input = $request->validate([
            'license' => ['required', 'string', 'max:190'],
            'site' => ['required', 'url:http,https', 'max:2048'],
        ]);
        $product = Product::where('license_product_slug', $productSlug)->whereIn('status', ['active', 'archived'])->firstOrFail();
        $license = License::where('product_id', $product->id)->where('key_hash', hash('sha256', $input['license']))
            ->where('status', 'active')->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->first();
        abort_unless($license, 403, 'license_invalid');
        $host = strtolower((string) parse_url($input['site'], PHP_URL_HOST));
        abort_unless($license->activations()->where('site_hash', hash('sha256', $host))->exists(), 403, 'site_not_activated');

        $package = $product->releases()->whereKey($release)->whereNotNull('published_at')->firstOrFail();
        abort_unless($package->package_path && Storage::disk($package->package_disk)->exists($package->package_path), 404, 'package_not_found');
        $path = Storage::disk($package->package_disk)->path($package->package_path);
        abort_unless(hash_file('sha256', $path) === $package->sha256, 410, 'package_integrity_failed');

        $download = response()->download($path, $product->slug . '-' . $package->version . '.zip', [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $download->headers->set('Cache-Control', 'no-store, private');
        return $download;
    }
}
