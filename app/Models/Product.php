<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['slug', 'type', 'name', 'description', 'status', 'license_product_slug'];

    public function releases(): HasMany
    {
        return $this->hasMany(ProductRelease::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }
}
