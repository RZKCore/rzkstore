<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_fresh_installation_redirects_to_web_installer(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/install');
    }

    public function test_installer_shows_server_requirements_and_setup_form(): void
    {
        $this->get('/install')
            ->assertOk()
            ->assertSee('Requisitos do servidor')
            ->assertSee('Dados da instalação')
            ->assertSee('admin_password_confirmation');
    }

    public function test_admin_can_create_product_and_publish_private_zip_release(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/products', [
            'name' => 'Dooplay Prime', 'type' => 'theme', 'status' => 'active',
        ])->assertRedirect('/admin/products');

        $product = Product::firstOrFail();
        $zip = new \ZipArchive();
        $temp = tempnam(sys_get_temp_dir(), 'rzkzip');
        $zip->open($temp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('readme.txt', 'test package');
        $zip->close();

        $this->actingAs($admin)->post("/admin/products/{$product->id}/releases", [
            'version' => '1.0.0', 'channel' => 'stable', 'package' => new UploadedFile($temp, 'product.zip', 'application/zip', null, true),
        ])->assertRedirect('/admin/products');

        $release = ProductRelease::firstOrFail();
        $this->assertSame(64, strlen($release->sha256));
        Storage::disk('local')->assertExists($release->package_path);
        @unlink($temp);
    }

    public function test_release_api_requires_matching_active_domain_and_hash_valid_package(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create(['slug' => 'dooplay', 'license_product_slug' => 'dooplay', 'type' => 'theme', 'name' => 'Dooplay', 'status' => 'active']);
        $plainKey = 'DOO-TEST-KEY';
        $license = License::create(['product_id' => $product->id, 'key_hash' => hash('sha256', $plainKey), 'key_prefix' => 'DOO-TEST', 'status' => 'active', 'activation_limit' => 1]);
        $packagePath = 'product-packages/test/release.zip';
        Storage::disk('local')->put($packagePath, 'mock-zip-content');
        $release = ProductRelease::create(['product_id' => $product->id, 'version' => '1.0.0', 'channel' => 'stable', 'package_disk' => 'local', 'package_path' => $packagePath, 'sha256' => hash('sha256', 'mock-zip-content'), 'package_size' => 16, 'published_at' => now()]);
        $this->actingAs($admin)->get('/admin');
        LicenseActivation::create(['license_id' => $license->id, 'site_hash' => hash('sha256', 'shop.example.com'), 'site_host' => 'shop.example.com', 'environment' => 'production', 'activated_at' => now()]);

        $this->getJson('/api/v1/products/dooplay/latest?license=' . $plainKey . '&site=https://shop.example.com')
            ->assertOk()->assertJsonPath('version', '1.0.0')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/api/v1/products/dooplay/releases/' . $release->id . '/download?license=' . $plainKey . '&site=https://shop.example.com')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/v1/products/dooplay/latest?license=' . $plainKey . '&site=https://other.example.com')->assertForbidden();

        $release->update(['sha256' => str_repeat('0', 64)]);
        $this->get('/api/v1/products/dooplay/releases/' . $release->id . '/download?license=' . $plainKey . '&site=https://shop.example.com')->assertStatus(410);
    }
}
