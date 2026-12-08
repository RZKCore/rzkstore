<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\Product;
use App\Models\UpdateRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class AdminController
{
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
        return view('admin.products', ['products' => Product::withCount(['releases', 'licenses'])->orderBy('name')->paginate(20)]);
    }

    public function createProduct()
    {
        return view('admin.product-form');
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
        $archive = new \ZipArchive();
        if (! extension_loaded('zip') || $archive->open($file->getRealPath()) !== true) {
            return back()->withErrors(['package' => 'O arquivo enviado não é um ZIP válido.']);
        }
        $archive->close();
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

    public function updates()
    {
        return view('admin.updates', ['updates' => UpdateRun::with('product')->latest()->paginate(25)]);
    }
}
