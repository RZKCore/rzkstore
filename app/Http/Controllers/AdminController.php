<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\AdminAuditEvent;
use App\Models\Product;
use App\Models\UpdateRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Support\GitHubReleaseClient;
use App\Support\PackageArchiveValidator;
use App\Support\ReleaseManifest;
use Illuminate\Support\Facades\Http;

class AdminController
{
    public function audit()
    {
        return view('admin.audit', ['events' => AdminAuditEvent::with('user')->latest()->paginate(50)]);
    }

    public function overview()
    {
        return view('admin.overview', [
            'products' => Product::count(),
            'licenses' => License::count(),
            'activeLicenses' => License::where('status', 'active')->count(),
            'updates' => UpdateRun::latest()->limit(5)->get(),
        ]);
    }

    public function products()
    {
        return view('admin.products', ['products' => Product::with(['releases' => fn ($query) => $query->orderByDesc('published_at')->orderByDesc('id')])->withCount(['releases', 'licenses'])->orderBy('name')->paginate(20)]);
    }

    public function createProduct()
    {
        return view('admin.product-form');
    }

    public function createRelease(Product $product)
    {
        return view('admin.release-form', compact('product'));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:100', 'unique:products,slug'],
            'type' => ['required', Rule::in(['theme', 'plugin', 'script', 'other'])],
            'license_product_slug' => ['nullable', 'alpha_dash:ascii', 'max:100', 'unique:products,license_product_slug'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
        ]);
        $slug = ($data['slug'] ?? '') ?: Str::slug($data['name']);
        $licenseSlug = ($data['license_product_slug'] ?? '') ?: $slug;
        $data['slug'] = $slug;
        $data['license_product_slug'] = $licenseSlug;
        validator(['slug' => $slug, 'license_product_slug' => $licenseSlug], [
            'slug' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:products,slug'],
            'license_product_slug' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:products,license_product_slug'],
        ])->validate();
        Product::create($data);

        return redirect()->route('admin.products')->with('status', 'Produto cadastrado.');
    }

    public function publishRelease(Request $request, Product $product)
    {
        $data = $request->validate([
            'version' => ['required', 'regex:/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,63}$/'],
            'channel' => ['required', Rule::in(['stable', 'beta', 'alpha'])],
            'release_notes' => ['nullable', 'string', 'max:20000'],
            'source_url' => ['nullable', 'url:https'],
            'source_tag' => ['nullable', 'string', 'max:190'],
            'package' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);
        $file = $data['package'];
        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return back()->withErrors(['package' => 'Envie um arquivo ZIP.']);
        }
        $archiveError = app(PackageArchiveValidator::class)->errorFor($file->getRealPath());
        if ($archiveError !== null) {
            return back()->withErrors(['package' => $archiveError]);
        }
        $path = $file->storeAs('product-packages/' . $product->id, Str::uuid() . '.zip', 'local');
        if (! $path) {
            return back()->withErrors(['package' => 'Não foi possível guardar o pacote privado.']);
        }
        try {
            $product->releases()->create([
            'version' => $data['version'],
            'channel' => $data['channel'],
            'package_disk' => 'local',
            'package_path' => $path,
            'sha256' => hash_file('sha256', Storage::disk('local')->path($path)),
            'package_size' => Storage::disk('local')->size($path),
            'release_notes' => $data['release_notes'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'source_tag' => $data['source_tag'] ?? null,
            'published_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.products')->with('status', 'Release publicada com verificação SHA-256.');
    }

    public function licenses()
    {
        return view('admin.licenses', ['licenses' => License::with('product')->latest()->paginate(25)]);
    }

    public function createLicense(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_name' => ['nullable', 'string', 'max:190'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'activation_limit' => ['required', 'integer', 'between:1,1000'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);
        $plainKey = 'RZK-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
        $license = License::create([
            ...$data,
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => substr($plainKey, 0, 12),
            'status' => 'active',
        ]);

        return redirect()->route('admin.licenses')->with('issued_license_once', ['key' => $plainKey, 'id' => $license->id]);
    }

    public function setLicenseStatus(Request $request, License $license)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'revoked'])]]);
        DB::transaction(function () use ($license, $data): void {
            $license->update(['status' => $data['status']]);
            if ($data['status'] !== 'active') $license->activations()->delete();
        });
        return redirect()->route('admin.licenses')->with('status', 'Status da licença atualizado.');
    }

    public function updates(GitHubReleaseClient $github, ReleaseManifest $verifier)
    {
        $preview = null;
        $error = null;
        $repository = trim((string) config('services.rzkstore.repository')) ?: 'RZKCore/rzkstore';
        $channel = strtolower(trim((string) config('services.rzkstore.update_channel', 'stable')));
        $cacheKey = 'rzkstore:update-preview:' . hash('sha256', $repository . '|' . $channel);
        if (request()->boolean('refresh')) {
            Cache::forget($cacheKey);
        }

        try {
            $preview = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($github, $verifier): array {
                $candidate = $github->latest();
                $manifest = $candidate['manifest'];
                $asset = collect($candidate['release']['assets'])->firstWhere('name', $manifest['asset'] ?? null);
                if (! is_array($asset) || (int) ($asset['size'] ?? 0) < 1 || (int) ($asset['size'] ?? 0) > 104857600) {
                    throw new \RuntimeException('O tamanho do pacote da Release é inválido ou excede 100 MiB.');
                }
                $assetUrl = $asset['browser_download_url'] ?? null;
                if (! is_string($assetUrl) || parse_url($assetUrl, PHP_URL_SCHEME) !== 'https'
                    || parse_url($assetUrl, PHP_URL_HOST) !== 'github.com'
                    || parse_url($assetUrl, PHP_URL_USER) !== null || parse_url($assetUrl, PHP_URL_PASS) !== null
                    || parse_url($assetUrl, PHP_URL_PORT) !== null) {
                    throw new \RuntimeException('URL do pacote GitHub inválida.');
                }
                $storagePath = storage_path('app');
                if (! is_dir($storagePath) || ! is_writable($storagePath)) {
                    throw new \RuntimeException('A pasta privada de armazenamento não está gravável.');
                }
                $temp = tempnam($storagePath, 'rzk-verify-');
                if (! is_string($temp)) {
                    throw new \RuntimeException('Não foi possível criar um arquivo temporário privado.');
                }
                try {
                    $headers = ['User-Agent' => 'RZKStore-Updater'];
                    if ($token = config('services.rzkstore.token')) $headers['Authorization'] = 'Bearer ' . $token;
                    $response = Http::withHeaders($headers)->withOptions(['sink' => $temp])->timeout(30)->get($assetUrl);
                    clearstatcache(true, $temp);
                    if (! $response->successful() || ! is_file($temp) || filesize($temp) !== (int) $asset['size']) {
                        throw new \RuntimeException('Pacote GitHub incompleto ou indisponível.');
                    }
                    $valid = $verifier->verify($manifest, $candidate['signature'], $temp, (string) config('services.rzkstore.public_key'));
                    if (! $valid) {
                        throw new \RuntimeException('A assinatura ou o checksum da Release não confere. Atualização bloqueada.');
                    }
                    return ['version' => $manifest['version'], 'channel' => $manifest['channel'] ?? 'unknown', 'sha256' => $manifest['sha256'], 'size' => (int) $asset['size'], 'verified' => true, 'notes' => $candidate['release']['body'] ?? ''];
                } finally {
                    @unlink($temp);
                }
            });
        } catch (\Throwable $exception) {
            $error = 'Pré-verificação indisponível: ' . $exception->getMessage();
        }

        return view('admin.updates', [
            'updates' => UpdateRun::with('product')->latest()->paginate(25),
            'preview' => $preview,
            'previewError' => $error,
            'repository' => $repository,
            'channel' => $channel,
        ]);
    }
}
