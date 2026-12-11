<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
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
        $this->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Configurações do sistema')
            ->assertSee('Envio de e-mails');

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
        $this->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('System settings')
            ->assertSee('Email delivery');

        $product = Product::create([
            'slug' => 'locale-product', 'license_product_slug' => 'locale-product',
            'type' => 'theme', 'name' => 'Locale Product', 'status' => 'active',
        ]);
        $license = License::create([
            'product_id' => $product->id, 'key_hash' => hash('sha256', 'locale-test-key'),
            'key_prefix' => 'RZK-LOCALE', 'status' => 'active', 'activation_limit' => 1,
        ]);

        $this->get(route('admin.products.create'))
            ->assertOk()->assertSee('New product')->assertSee('Product information');
        $this->get(route('admin.products.show', $product))
            ->assertOk()->assertSee('Version history')->assertSee('Product audit log');
        $this->get(route('admin.products.edit', $product))
            ->assertOk()->assertSee('Edit product')->assertSee('Save changes');
        $this->get(route('admin.products.releases.create', $product))
            ->assertOk()->assertSee('Publish release')->assertSee('ZIP package');
        $this->get(route('admin.licenses.show', $license))
            ->assertOk()->assertSee('License details')->assertSee('Activated domains')->assertSee('Validation events');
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
