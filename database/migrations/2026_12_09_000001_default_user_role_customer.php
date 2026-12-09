<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 24)->default('customer')->change();
        });
    }

    public function down(): void
    {
        // Keep the least-privilege default on rollback; changing this back to admin is unsafe.
    }
};
