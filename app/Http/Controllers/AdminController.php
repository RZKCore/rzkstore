<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\Product;
use App\Models\UpdateRun;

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

    public function licenses()
    {
        return view('admin.licenses', ['licenses' => License::with('product')->latest()->paginate(25)]);
    }

    public function updates()
    {
        return view('admin.updates', ['updates' => UpdateRun::with('product')->latest()->paginate(25)]);
    }
}
