<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseActivation extends Model
{
    protected $fillable = ['license_id', 'site_hash', 'site_host', 'environment', 'activated_at', 'last_checked_at'];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'last_checked_at' => 'datetime'];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
