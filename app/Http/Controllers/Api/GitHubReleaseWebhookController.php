<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class GitHubReleaseWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) SystemSetting::read('updates.github_webhook_secret', '');
        if ($secret === '') {
            $secret = (string) env('GITHUB_WEBHOOK_SECRET', '');
        }
        $signature = (string) $request->header('X-Hub-Signature-256', '');

        if ($secret === '' || $signature === '') {
            return response()->json(['error' => 'webhook_not_configured'], 403);
        }

        $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'invalid_signature'], 403);
        }

        if ($request->header('X-GitHub-Event') !== 'release') {
            return response()->json(['status' => 'ignored_event']);
        }

        $payload = $request->json()->all();
        if (($payload['action'] ?? '') !== 'published') {
            return response()->json(['status' => 'ignored_action']);
        }

        $repoName = (string) ($payload['repository']['name'] ?? '');
        $slug = str_contains(strtolower($repoName), 'zetaflix') ? 'zetaflix' : strtolower($repoName);
        $product = Product::where('license_product_slug', $slug)->first();

        if (! $product) {
            return response()->json(['error' => 'product_not_found'], 404);
        }

        $releaseData = $payload['release'] ?? [];
        $version = ltrim((string) ($releaseData['tag_name'] ?? ''), 'vV');
        if ($version === '') {
            return response()->json(['error' => 'missing_version'], 422);
        }

        $channel = ! empty($releaseData['prerelease']) ? 'rc' : 'stable';
        $zipAsset = collect($releaseData['assets'] ?? [])->first(
            fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.zip')
        );

        if (! $zipAsset || empty($zipAsset['browser_download_url'])) {
            return response()->json(['error' => 'zip_asset_not_found'], 422);
        }

        $downloadUrl = (string) $zipAsset['browser_download_url'];
        if (! str_starts_with($downloadUrl, 'https://')) {
            return response()->json(['error' => 'invalid_asset_url'], 422);
        }

        $response = Http::timeout(60)->get($downloadUrl);
        if (! $response->successful()) {
            return response()->json(['error' => 'asset_download_failed'], 502);
        }

        $disk = 'local';
        $relativePath = "releases/{$slug}/{$slug}-{$version}.zip";
        Storage::disk($disk)->put($relativePath, $response->body());
        $sha256 = hash_file('sha256', Storage::disk($disk)->path($relativePath));

        $release = ProductRelease::updateOrCreate(
            [
                'product_id' => $product->id,
                'version'    => $version,
                'channel'    => $channel,
            ],
            [
                'package_disk'  => $disk,
                'package_path'  => $relativePath,
                'sha256'        => $sha256,
                'release_notes' => (string) ($releaseData['body'] ?? ''),
                'published_at'  => now(),
            ]
        );

        return response()->json([
            'status'     => 'synced',
            'product'    => $slug,
            'version'    => $release->version,
            'channel'    => $release->channel,
            'sha256'     => $release->sha256,
        ], 201);
    }
}
