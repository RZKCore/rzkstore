<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_and_keep_panel_language_in_session(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertSee('Visão geral');

        $this->post(route('admin.locale'), ['locale' => 'en'])
            ->assertRedirect();

        $this->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Overview')
            ->assertSee('Recent updates');

        $this->get(route('admin.products'))
            ->assertOk()
            ->assertSee('Product catalog')
            ->assertSee('Release channel');

        $this->get(route('admin.licenses'))
            ->assertOk()
            ->assertSee('Issue license')
            ->assertSee('unlimited activations');

        $this->get(route('admin.audit'))
            ->assertOk()
            ->assertSee('Admin audit log')
            ->assertSee('Recent actions');
    }

    public function test_admin_locale_rejects_unsupported_language(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.locale'), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');
    }

    public function test_non_admin_cannot_change_panel_language(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->post(route('admin.locale'), ['locale' => 'en'])
            ->assertForbidden();
    }
}
