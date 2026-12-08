<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductRelease extends Model
{
    protected $fillable = ['product_id', 'version', 'channel', 'package_disk', 'package_path', 'sha256', 'package_size', 'release_notes', 'source_url', 'source_tag', 'requirements', 'published_at'];

    protected function casts(): array
    {
        return ['requirements' => 'array', 'published_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
