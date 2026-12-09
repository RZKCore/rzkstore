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
use App\Support\ReleaseInstaller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Database\QueryException;
use Throwable;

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
            'version' => [
                'required',
                'regex:/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,63}$/',
                Rule::unique('product_releases', 'version')->where('product_id', $product->id),
            ],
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
            if ($exception instanceof QueryException && ($exception->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->withErrors([
                    'version' => 'Esta versão já foi publicada para este produto. Informe um novo número de versão; releases existentes são preservadas.',
                ]);
            }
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
        $this->reconcileInterruptedScriptUpdates();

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
                $download = $this->downloadVerifiedRelease($candidate, $verifier);
                try {
                    return [
                        'version' => $download['manifest']['version'],
                        'channel' => $download['manifest']['channel'] ?? 'unknown',
                        'sha256' => $download['manifest']['sha256'],
                        'size' => filesize($download['path']),
                        'verified' => true,
                        'notes' => $candidate['release']['body'] ?? '',
                    ];
                } finally {
                    @unlink($download['path']);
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
            'updaterEnabled' => (bool) config('services.rzkstore.updater_enabled'),
            'installedVersion' => $this->installedVersion(),
            'updateAvailable' => is_array($preview) && version_compare((string) $preview['version'], $this->installedVersion(), '>'),
        ]);
    }

    public function installUpdate(Request $request, GitHubReleaseClient $github, ReleaseManifest $verifier, PackageArchiveValidator $archiveValidator, ReleaseInstaller $installer)
    {
        if (! config('services.rzkstore.updater_enabled')) {
            return back()->withErrors(['update' => 'A instalação automática está desativada nesta hospedagem.']);
        }

        $request->validate(['backup_confirmed' => ['required', 'accepted']]);
        $storagePath = storage_path('app');
        if (! is_dir($storagePath) || ! is_writable($storagePath)) {
            return back()->withErrors(['update' => 'A pasta privada de armazenamento não está gravável.']);
        }
        $lock = fopen($storagePath . DIRECTORY_SEPARATOR . 'rzkstore-update.lock', 'c+');
        if (! is_resource($lock) || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return back()->withErrors(['update' => 'Já existe uma atualização em andamento.']);
        }

        $packagePath = null;
        $run = null;
        $maintenanceEnabled = false;
        try {
            @set_time_limit(300);
            $candidate = $github->latest();
            $download = $this->downloadVerifiedRelease($candidate, $verifier);
            $packagePath = $download['path'];
            $manifest = $download['manifest'];
            $archiveError = $archiveValidator->errorFor($packagePath);
            if ($archiveError !== null) throw new \RuntimeException($archiveError);

            $fromVersion = $this->installedVersion();
            $toVersion = (string) ($manifest['version'] ?? '');
            if ($toVersion === '' || ! version_compare($toVersion, $fromVersion, '>')) {
                throw new \RuntimeException('A Release encontrada não é mais nova que a versão instalada.');
            }

            $run = UpdateRun::create([
                'target_type' => 'script',
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'status' => 'running',
                'package_sha256' => $manifest['sha256'],
                'started_by' => auth()->id(),
                'started_at' => now(),
            ]);

            if (Artisan::call('down', ['--retry' => 60]) !== 0) {
                throw new \RuntimeException('Não foi possível ativar o modo de manutenção.');
            }
            $maintenanceEnabled = true;
            $result = $installer->install($packagePath, $manifest, function (): void {
                Artisan::call('optimize:clear');
                $exit = Artisan::call('migrate', ['--force' => true]);
                if ($exit !== 0) throw new \RuntimeException('As migrações do banco não foram concluídas.');
                if (Artisan::call('route:list') !== 0) {
                    throw new \RuntimeException('A verificação de inicialização do aplicativo falhou.');
                }
            }, (string) $run->id);

            $run->update(['status' => 'success', 'finished_at' => now()]);
            return redirect()->route('admin.updates')->with('status', "RZKStore atualizado para {$toVersion}. Backup interno dos arquivos: {$result['backup_id']}.");
        } catch (Throwable $exception) {
            if ($run) {
                $run->update([
                    'status' => 'failed',
                    'failure_summary' => mb_substr($exception->getMessage(), 0, 2000),
                    'finished_at' => now(),
                ]);
            }
            return back()->withErrors(['update' => 'A atualização foi interrompida: ' . $exception->getMessage()]);
        } finally {
            if ($maintenanceEnabled) {
                try {
                    Artisan::call('up');
                } catch (Throwable) {
                    // The DirectAdmin operator can remove storage/framework/down if the host aborts this request.
                }
            }
            if ($packagePath) @unlink($packagePath);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function downloadVerifiedRelease(array $candidate, ReleaseManifest $verifier): array
    {
        $manifest = $candidate['manifest'] ?? null;
        if (! is_array($manifest)) throw new \RuntimeException('Manifesto GitHub inválido.');
        if (! is_string($manifest['version'] ?? null)
            || ! preg_match('/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,63}$/', $manifest['version'])
            || ($manifest['channel'] ?? null) !== strtolower((string) config('services.rzkstore.update_channel', 'stable'))) {
            throw new \RuntimeException('Versão ou canal do manifesto não corresponde à configuração da hospedagem.');
        }
        $asset = collect($candidate['release']['assets'] ?? [])->firstWhere('name', $manifest['asset'] ?? null);
        $size = (int) ($asset['size'] ?? 0);
        if (! is_array($asset) || $size < 1 || $size > 104857600) {
            throw new \RuntimeException('O tamanho do pacote da Release é inválido ou excede 100 MiB.');
        }
        $assetUrl = $asset['browser_download_url'] ?? null;
        if (! is_string($assetUrl) || parse_url($assetUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($assetUrl, PHP_URL_HOST) !== 'github.com'
            || parse_url($assetUrl, PHP_URL_USER) !== null || parse_url($assetUrl, PHP_URL_PASS) !== null
            || parse_url($assetUrl, PHP_URL_PORT) !== null) {
            throw new \RuntimeException('URL do pacote GitHub inválida.');
        }
        $path = tempnam(storage_path('app'), 'rzk-update-');
        if (! is_string($path)) throw new \RuntimeException('Não foi possível criar arquivo temporário privado.');
        try {
            $headers = ['User-Agent' => 'RZKStore-Updater'];
            if ($token = config('services.rzkstore.token')) $headers['Authorization'] = 'Bearer ' . $token;
            $response = Http::withHeaders($headers)->withOptions(['sink' => $path])->timeout(120)->get($assetUrl);
            clearstatcache(true, $path);
            if (! $response->successful() || ! is_file($path) || filesize($path) !== $size) {
                throw new \RuntimeException('Pacote GitHub incompleto ou indisponível.');
            }
            if (! $verifier->verify($manifest, (string) ($candidate['signature'] ?? ''), $path, (string) config('services.rzkstore.public_key'))) {
                throw new \RuntimeException('A assinatura ou o checksum da Release não confere. Atualização bloqueada.');
            }
            return ['path' => $path, 'manifest' => $manifest];
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }
    }

    private function installedVersion(): string
    {
        $marker = storage_path('app/rzkstore-version');
        $version = is_file($marker) ? trim((string) file_get_contents($marker)) : '';
        return $version !== '' ? $version : (string) config('services.rzkstore.version', '0.1.0-dev');
    }

    private function reconcileInterruptedScriptUpdates(): void
    {
        $staleBefore = now()->subMinutes(15);
        $runs = UpdateRun::query()
            ->where('target_type', 'script')
            ->where('status', 'running')
            ->where('started_at', '<', $staleBefore)
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();

        if ($runs->isEmpty()) return;

        $installed = $this->installedVersion();
        DB::transaction(function () use ($runs, $installed): void {
            $successfulTargetAlreadyRecorded = UpdateRun::query()
                ->where('target_type', 'script')
                ->where('status', 'success')
                ->where('to_version', $installed)
                ->exists();
            $targetSuccessAssigned = $successfulTargetAlreadyRecorded;

            foreach ($runs as $run) {
                $lockedRun = UpdateRun::query()->lockForUpdate()->find($run->id);
                if (! $lockedRun || $lockedRun->status !== 'running') continue;

                if ($lockedRun->to_version === $installed && ! $targetSuccessAssigned) {
                    $lockedRun->update([
                        'status' => 'success',
                        'failure_summary' => null,
                        'finished_at' => now(),
                    ]);
                    $targetSuccessAssigned = true;
                    continue;
                }

                $summary = $lockedRun->to_version === $installed
                    ? "Tentativa interrompida; a versão {$installed} já foi registrada por outra execução."
                    : "Tentativa interrompida sem confirmação da versão {$lockedRun->to_version}; versão atual identificada: {$installed}.";
                $lockedRun->update([
                    'status' => 'failed',
                    'failure_summary' => $summary,
                    'finished_at' => now(),
                ]);
            }
        });
    }
}
