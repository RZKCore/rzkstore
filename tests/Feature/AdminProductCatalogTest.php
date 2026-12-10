<?php

namespace Tests\Feature;

use App\Models\AdminAuditEvent;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_preserves_existing_license_validation_and_release_delivery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$product, $license, $plainKey] = $this->makeProductWithLicense();
        $host = 'site.example.com';
        LicenseActivation::create([
            'license_id' => $license->id,
            'site_hash' => hash('sha256', $host),
            'site_host' => $host,
            'environment' => 'production',
            'activated_at' => now(),
            'last_checked_at' => now(),
        ]);
        ProductRelease::create([
            'product_id' => $product->id,
            'version' => '1.2.0',
            'channel' => 'stable',
            'sha256' => str_repeat('a', 64),
            'package_size' => 1234,
            'release_notes' => 'Manutenção e correções.',
            'requirements' => ['php' => '>=8.3', 'wordpress' => '>=6.2'],
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Produto arquivado',
            'description' => 'Mantido para clientes existentes.',
            'status' => 'archived',
            'reason' => 'Catálogo substituído por nova linha',
        ])->assertRedirect(route('admin.products.show', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Produto arquivado',
            'slug' => 'catalog-test',
            'license_product_slug' => 'catalog-test',
            'status' => 'archived',
        ]);
        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'status' => 'active']);
        $this->assertDatabaseHas('product_releases', ['product_id' => $product->id, 'version' => '1.2.0']);

        $this->postJson('/license-api', [
            'action' => 'check_license',
            'product' => $product->license_product_slug,
            'license' => $plainKey,
            'url' => 'https://' . $host,
        ])->assertOk()->assertJsonPath('license', 'valid');

        $this->getJson(route('api.releases.latest', [
            'productSlug' => $product->license_product_slug,
            'license' => $plainKey,
            'site' => 'https://' . $host,
        ]))->assertOk()->assertJsonPath('version', '1.2.0')->assertJsonPath('requirements.php', '>=8.3');

        $event = AdminAuditEvent::where('action', 'admin.products.update')->firstOrFail();
        $this->assertContains('status', $event->metadata['changed_fields']);
        $this->assertSame('active', $event->metadata['before']['status']);
        $this->assertSame('archived', $event->metadata['after']['status']);
    }

    public function test_product_with_licenses_cannot_be_moved_back_to_draft(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$product] = $this->makeProductWithLicense();

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'description' => $product->description,
            'status' => 'draft',
            'reason' => 'Tentativa de ocultar o produto',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'active']);
    }

    public function test_product_detail_shows_immutable_identifiers_and_release_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$product] = $this->makeProductWithLicense();
        ProductRelease::create([
            'product_id' => $product->id,
            'version' => '2.0.0',
            'channel' => 'beta',
            'sha256' => str_repeat('b', 64),
            'package_size' => 2048,
            'release_notes' => 'Notas completas da versão beta.',
            'requirements' => ['php' => '>=8.3'],
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('catalog-test')
            ->assertSee('2.0.0')
            ->assertSee(str_repeat('b', 64))
            ->assertSee('Notas completas da versão beta.')
            ->assertSee('>=8.3');
    }

    /** @return array{Product, License, string} */
    private function makeProductWithLicense(): array
    {
        $product = Product::create([
            'slug' => 'catalog-test',
            'license_product_slug' => 'catalog-test',
            'type' => 'theme',
            'name' => 'Catálogo de teste',
            'status' => 'active',
        ]);
        $plainKey = 'RZK-CATALOG-TEST';
        $license = License::create([
            'product_id' => $product->id,
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => 'RZK-CATALOG',
            'status' => 'active',
            'activation_limit' => 2,
        ]);

        return [$product, $license, $plainKey];
    }
}
