<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\LicenseActivation;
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
use App\Support\UpdatePreflight;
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
        $filters = request()->validate([
            'q' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'revoked'])],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);
        $query = License::with('product')->withCount('activations')->latest();
        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($query) use ($search): void {
                $query->where('key_prefix', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('customer_email', 'like', '%' . $search . '%')
                    ->orWhereHas('activations', fn ($activations) => $activations->where('site_host', 'like', '%' . $search . '%'));
            });
        }
        if (! empty($filters['status'])) $query->where('status', $filters['status']);
        if (! empty($filters['product_id'])) $query->where('product_id', $filters['product_id']);

        return view('admin.licenses', [
            'licenses' => $query->paginate(25)->withQueryString(),
            'products' => Product::orderBy('name')->get(),
            'activeProducts' => Product::where('status', 'active')->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function showLicense(License $license)
    {
        $license->load(['product', 'activations' => fn ($query) => $query->orderByDesc('activated_at')]);

        return view('admin.license-detail', [
            'license' => $license,
            'adminEvents' => AdminAuditEvent::with('user')
                ->where('subject_type', 'License')->where('subject_id', $license->id)->latest()->limit(50)->get(),
            'licenseEvents' => $license->events()->latest('created_at')->limit(50)->get(),
        ]);
    }

    public function updateLicense(Request $request, License $license)
    {
        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:190'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'activation_limit' => ['required', 'integer', 'between:1,1000'],
            'expires_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        $activeCount = 0;
        $updated = DB::transaction(function () use ($license, $data, &$activeCount): bool {
            $locked = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            $activeCount = $locked->activations()->count();
            if ((int) $data['activation_limit'] < $activeCount) return false;
            $locked->update(collect($data)->except('reason')->all());

            return true;
        }, 3);
        if (! $updated) {
            return back()->withInput()->withErrors(['activation_limit' => "O limite não pode ficar abaixo das {$activeCount} ativações atuais. Libere domínios específicos antes de reduzir o limite."]);
        }

        return redirect()->route('admin.licenses.show', $license)->with('status', 'Dados da licença atualizados.');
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
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended', 'revoked'])],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        $permanentlyRevoked = false;
        $updated = DB::transaction(function () use ($license, $data, &$permanentlyRevoked): bool {
            $locked = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'revoked' && $data['status'] !== 'revoked') {
                $permanentlyRevoked = true;
                return false;
            }
            $locked->update(['status' => $data['status']]);

            return true;
        }, 3);
        if (! $updated && $permanentlyRevoked) {
            return back()->withInput()->withErrors(['status' => 'Uma licença revogada não pode ser reativada. Emita uma nova licença se o acesso precisar ser restaurado.']);
        }

        return redirect()->route('admin.licenses.show', $license)->with('status', 'Status atualizado; as ativações foram preservadas.');
    }

    public function releaseLicenseActivation(Request $request, License $license, LicenseActivation $activation)
    {
        $request->validate(['reason' => ['required', 'string', 'min:8', 'max:500']]);
        DB::transaction(function () use ($license, $activation): void {
            $locked = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            $locked->activations()->whereKey($activation->id)->firstOrFail()->delete();
        }, 3);

        return redirect()->route('admin.licenses.show', $license)->with('status', 'Domínio liberado da licença.');
    }

    public function updates(GitHubReleaseClient $github, ReleaseManifest $verifier, UpdatePreflight $preflight)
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
                $manifest = $candidate['manifest'];
                $signatureVerified = $verifier->verifyManifestSignature($manifest, (string) ($candidate['signature'] ?? ''), (string) config('services.rzkstore.public_key'));
                if (! $signatureVerified) throw new \RuntimeException('A assinatura do manifesto da Release não confere.');
                $asset = collect($candidate['release']['assets'] ?? [])->firstWhere('name', $manifest['asset'] ?? null);
                $size = (int) ($asset['size'] ?? 0);
                if (! $asset || $size < 1 || $size > 104857600 || $size !== (int) ($manifest['size'] ?? -1)) {
                    throw new \RuntimeException('O pacote publicado não corresponde ao tamanho do manifesto.');
                }
                return [
                    'version' => $manifest['version'],
                    'channel' => $manifest['channel'] ?? 'unknown',
                    'sha256' => $manifest['sha256'],
                    'size' => $size,
                    'verified' => true,
                    'notes' => $candidate['release']['body'] ?? '',
                ];
            });
        } catch (\Throwable $exception) {
            $error = 'Pré-verificação indisponível: ' . $exception->getMessage();
        }

        $preflightChecks = $preflight->checks((int) ($preview['size'] ?? 0));

        return view('admin.updates', [
            'updates' => UpdateRun::with('product')->latest()->paginate(25),
            'preview' => $preview,
            'previewError' => $error,
            'repository' => $repository,
            'channel' => $channel,
            'updaterEnabled' => (bool) config('services.rzkstore.updater_enabled'),
            'installedVersion' => $this->installedVersion(),
            'updateAvailable' => is_array($preview) && version_compare((string) $preview['version'], $this->installedVersion(), '>'),
            'preflightChecks' => $preflightChecks,
            'preflightFailures' => $preflight->blockingFailures($preflightChecks),
        ]);
    }

    public function installUpdate(Request $request, UpdatePreflight $preflight)
    {
        if (! config('services.rzkstore.updater_enabled')) {
            return back()->withErrors(['update' => 'A instalação automática está desativada nesta hospedagem.']);
        }

        $request->validate(['backup_confirmed' => ['required', 'accepted']]);
        $failures = $preflight->blockingFailures($preflight->checks());
        if ($failures !== []) {
            return back()->withErrors(['update' => 'Pré-verificação bloqueou a fila: ' . $failures[0]['name'] . ' — ' . $failures[0]['details']]);
        }
        if (! is_dir(storage_path('app')) || ! is_writable(storage_path('app'))) {
            return back()->withErrors(['update' => 'A pasta privada de armazenamento não está gravável.']);
        }
        if (UpdateRun::query()->whereIn('target_type', ['script', 'simulation'])->whereIn('status', ['queued', 'running'])->exists()) {
            return back()->withErrors(['update' => 'Já existe uma atualização aguardando processamento ou em andamento.']);
        }
        $run = UpdateRun::create([
            'target_type' => 'script',
            'from_version' => $this->installedVersion(),
            'to_version' => null,
            'status' => 'queued',
            'stage' => 'queued',
            'started_by' => auth()->id(),
            'started_at' => now(),
        ]);
        return redirect()->route('admin.updates')->with('status', "Atualização #{$run->id} adicionada à fila. O processo em segundo plano instalará o pacote depois de validar assinatura e checksum.");
    }

    public function simulateUpdate()
    {
        if (UpdateRun::query()->whereIn('target_type', ['script', 'simulation'])->whereIn('status', ['queued', 'running'])->exists()) {
            return back()->withErrors(['simulation' => 'Já existe uma atualização ou simulação aguardando processamento.']);
        }

        $run = UpdateRun::create([
            'target_type' => 'simulation',
            'from_version' => $this->installedVersion(),
            'to_version' => null,
            'status' => 'queued',
            'stage' => 'queued',
            'started_by' => auth()->id(),
            'started_at' => now(),
        ]);

        return redirect()->route('admin.updates')->with('status', "Simulação #{$run->id} adicionada à fila; o pacote será validado sem trocar arquivos ou executar migrações.");
    }

    private function installedVersion(): string
    {
        $marker = storage_path('app/rzkstore-version');
        $version = is_file($marker) ? trim((string) file_get_contents($marker)) : '';
        return $version !== '' ? $version : (string) config('services.rzkstore.version', '0.1.0-dev');
    }

    private function reconcileInterruptedScriptUpdates(): void
    {
        $lockPath = storage_path('app/rzkstore-update.lock');
        $lock = @fopen($lockPath, 'c+');
        if (! is_resource($lock) || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return;
        }

        try {
            // The worker holds this same lock for its complete lifetime. Therefore
            // an old running row can be reconciled promptly without racing a live update.
            $staleBefore = now()->subMinutes(2);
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

                foreach ($runs as $run) {
                    $lockedRun = UpdateRun::query()->lockForUpdate()->find($run->id);
                    if (! $lockedRun || $lockedRun->status !== 'running') continue;

                if ($lockedRun->target_type === 'script' && $lockedRun->to_version === $installed && ! $successfulTargetAlreadyRecorded) {
                        $lockedRun->update([
                            'status' => 'success',
                            'stage' => 'completed',
                            'failure_summary' => null,
                            'finished_at' => now(),
                        ]);
                        $successfulTargetAlreadyRecorded = true;
                        continue;
                    }

                    if ($lockedRun->to_version === $installed || version_compare($installed, (string) $lockedRun->to_version, '>')) {
                        $summary = $lockedRun->to_version === $installed
                            ? "Execução antiga reconciliada; a versão {$installed} já consta em outro registro de sucesso."
                            : "Execução antiga encerrada; a instalação atual já avançou para {$installed}. Nenhum arquivo foi revertido.";
                        $lockedRun->update([
                            'status' => 'failed',
                            'stage' => 'failed',
                            'failure_summary' => $summary,
                            'finished_at' => now(),
                        ]);
                    }
                    // If the requested target is newer than the installed marker, keep
                    // the run blocking new updates; partial files may need manual rollback.
                }
            });
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
