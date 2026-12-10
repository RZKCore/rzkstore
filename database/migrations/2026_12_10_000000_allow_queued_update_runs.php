<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('update_runs', function (Blueprint $table): void {
            $table->string('to_version', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('update_runs', function (Blueprint $table): void {
            $table->string('to_version', 64)->default('unknown')->change();
        });
        Illuminate\Support\Facades\DB::table('update_runs')->whereNull('to_version')->update(['to_version' => 'unknown']);
        Schema::table('update_runs', function (Blueprint $table): void {
            $table->string('to_version', 64)->default('unknown')->nullable(false)->change();
        });
    }
};
