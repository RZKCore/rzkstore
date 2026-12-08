<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('type', 32)->index();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->string('license_product_slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('product_releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('version', 64);
            $table->string('channel', 24)->default('stable')->index();
            $table->string('package_disk', 32)->default('local');
            $table->string('package_path', 500)->nullable();
            $table->char('sha256', 64)->nullable();
            $table->unsignedBigInteger('package_size')->nullable();
            $table->text('release_notes')->nullable();
            $table->string('source_url', 1000)->nullable();
            $table->string('source_tag', 190)->nullable();
            $table->json('requirements')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version']);
        });

        Schema::create('licenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('key_hash', 64)->unique();
            $table->string('key_prefix', 24)->index();
            $table->string('customer_name', 190)->nullable();
            $table->string('customer_email', 190)->nullable()->index();
            $table->string('status', 24)->default('active')->index();
            $table->unsignedInteger('activation_limit')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('license_activations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('site_hash', 64);
            $table->string('site_host', 253);
            $table->string('environment', 24)->default('production');
            $table->timestamp('activated_at');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'site_hash']);
            $table->index(['site_host', 'environment']);
        });

        Schema::create('update_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_type', 24)->index();
            $table->string('from_version', 64)->nullable();
            $table->string('to_version', 64);
            $table->string('status', 24)->index();
            $table->string('package_sha256', 64)->nullable();
            $table->text('failure_summary')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_runs');
        Schema::dropIfExists('license_activations');
        Schema::dropIfExists('licenses');
        Schema::dropIfExists('product_releases');
        Schema::dropIfExists('products');
    }
};
