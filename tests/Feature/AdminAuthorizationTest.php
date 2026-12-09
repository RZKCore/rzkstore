<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_open_admin_pages_or_submit_admin_actions(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/products/create')->assertForbidden();
        $this->actingAs($user)->post('/admin/products', [
            'name' => 'Unauthorized product',
            'type' => 'theme',
            'status' => 'active',
        ])->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
    }

    public function test_new_users_default_to_a_non_admin_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame('customer', $user->fresh()->role);
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_non_admin_cannot_authenticate_to_the_admin_panel(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'long-customer-password']);
        $lock = storage_path('app/installed.lock');
        $previousLock = is_file($lock) ? file_get_contents($lock) : null;
        @mkdir(dirname($lock), 0775, true);
        file_put_contents($lock, 'test');

        try {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'long-customer-password',
            ])->assertSessionHasErrors('email');
        } finally {
            if ($previousLock === null) {
                @unlink($lock);
            } else {
                file_put_contents($lock, $previousLock);
            }
        }
    }
}
