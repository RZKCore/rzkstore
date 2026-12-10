<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('update_runs', function (Blueprint $table): void {
            $table->string('stage', 40)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('update_runs', function (Blueprint $table): void {
            $table->dropColumn('stage');
        });
    }
};
