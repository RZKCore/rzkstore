<?php

namespace Tests\Feature;

use App\Models\UpdateRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InterruptedUpdateRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_running_update_is_reconciled_when_worker_lock_is_free_and_installed_version_is_newer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        config(['services.rzkstore.update_channel' => 'stable']);
        Cache::flush();
        Http::fake(['api.github.com/repos/RZKCore/rzkstore/releases/latest' => Http::response(['message' => 'Not Found'], 404)]);

        $marker = storage_path('app/rzkstore-version');
        $previousMarker = is_file($marker) ? file_get_contents($marker) : null;
        file_put_contents($marker, "0.1.3-rc.8\n");
        $run = UpdateRun::create([
            'target_type' => 'script', 'from_version' => '0.1.3-rc.6', 'to_version' => '0.1.3-rc.7',
            'status' => 'running', 'started_at' => now()->subMinutes(3),
        ]);

        try {
            $this->actingAs($admin)->get(route('admin.updates'))->assertOk();
            $run->refresh();
            $this->assertSame('failed', $run->status);
            $this->assertStringContainsString('avançou para 0.1.3-rc.8', (string) $run->failure_summary);
        } finally {
            if ($previousMarker === null) @unlink($marker); else file_put_contents($marker, $previousMarker);
        }
    }

    public function test_live_worker_lock_prevents_reconciling_a_running_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        config(['services.rzkstore.update_channel' => 'stable']);
        Cache::flush();
        Http::fake(['api.github.com/repos/RZKCore/rzkstore/releases/latest' => Http::response(['message' => 'Not Found'], 404)]);

        $marker = storage_path('app/rzkstore-version');
        $previousMarker = is_file($marker) ? file_get_contents($marker) : null;
        file_put_contents($marker, "0.1.3-rc.8\n");
        $run = UpdateRun::create([
            'target_type' => 'script', 'from_version' => '0.1.3-rc.6', 'to_version' => '0.1.3-rc.7',
            'status' => 'running', 'started_at' => now()->subMinutes(3),
        ]);
        $lock = fopen(storage_path('app/rzkstore-update.lock'), 'c+');
        self::assertIsResource($lock);

        try {
            self::assertTrue(flock($lock, LOCK_EX | LOCK_NB));
            $this->actingAs($admin)->get(route('admin.updates'))->assertOk();
            $this->assertSame('running', $run->fresh()->status);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
            if ($previousMarker === null) @unlink($marker); else file_put_contents($marker, $previousMarker);
        }
    }
}
