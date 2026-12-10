<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseEntitlementContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_activation_limit_is_unlimited_in_the_legacy_api_contract(): void
    {
        $product = $this->makeProduct();
        $plainKey = 'RZK-UNLIMITED-CONTRACT';
        License::create([
            'product_id' => $product->id,
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => 'RZK-UNLIMITED',
            'status' => 'active',
            'activation_limit' => 0,
        ]);

        foreach (['one.example.com', 'two.example.com'] as $host) {
            $this->postJson('/license-api', [
                'action' => 'activate_license',
                'product' => $product->license_product_slug,
                'license' => $plainKey,
                'url' => 'https://' . $host,
            ])->assertOk()->assertJsonPath('license', 'valid');
        }

        $this->postJson('/license-api', [
            'action' => 'check_license',
            'product' => $product->license_product_slug,
            'license' => $plainKey,
            'url' => 'https://one.example.com',
        ])->assertOk()
            ->assertJsonPath('site_count', 2)
            ->assertJsonPath('license_limit', 0)
            ->assertJsonPath('activations_left', 'unlimited')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertDatabaseCount('license_activations', 2);
    }

    public function test_administrator_can_set_zero_limit_even_when_existing_domains_are_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();
        $license = License::create([
            'product_id' => $product->id,
            'key_hash' => hash('sha256', 'RZK-FINITE-TO-UNLIMITED'),
            'key_prefix' => 'RZK-FINITE',
            'status' => 'active',
            'activation_limit' => 1,
        ]);
        LicenseActivation::create([
            'license_id' => $license->id,
            'site_hash' => hash('sha256', 'active.example.com'),
            'site_host' => 'active.example.com',
            'environment' => 'production',
            'activated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.licenses.update', $license), [
            'customer_name' => 'Cliente',
            'customer_email' => 'cliente@example.com',
            'activation_limit' => 0,
            'reason' => 'Mudança aprovada para plano ilimitado',
        ])->assertRedirect(route('admin.licenses.show', $license));

        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'activation_limit' => 0]);
    }

    public function test_administrator_can_issue_an_unlimited_license(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();

        $this->actingAs($admin)->post(route('admin.licenses.store'), [
            'product_id' => $product->id,
            'activation_limit' => 0,
        ])->assertRedirect(route('admin.licenses'))
            ->assertSessionHas('issued_license_once');

        $this->assertDatabaseHas('licenses', [
            'product_id' => $product->id,
            'activation_limit' => 0,
            'status' => 'active',
        ]);
    }

    private function makeProduct(): Product
    {
        return Product::create([
            'slug' => 'entitlement-contract-test',
            'license_product_slug' => 'entitlement-contract-test',
            'type' => 'theme',
            'name' => 'Entitlement contract test',
            'status' => 'active',
        ]);
    }
}
