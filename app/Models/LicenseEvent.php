<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['license_id', 'action', 'site_hash', 'site_host', 'result', 'ip_hash', 'created_at'];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
