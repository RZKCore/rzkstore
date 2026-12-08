<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 32)->index();
            $table->char('site_hash', 64)->nullable()->index();
            $table->string('site_host', 253)->nullable();
            $table->string('result', 32)->index();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_events');
    }
};
