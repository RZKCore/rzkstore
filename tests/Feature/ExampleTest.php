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
use Illuminate\Support\Facades\Http;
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
            'version' => '1.0.0', 'channel' => 'stable', 'requirements' => '{"php":">=8.3"}', 'package' => new UploadedFile($temp, 'product.zip', 'application/zip', null, true),
        ])->assertRedirect('/admin/products');

        $release = ProductRelease::firstOrFail();
        $this->assertSame(64, strlen($release->sha256));
        $this->assertSame('>=8.3', $release->requirements['php']);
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

    public function test_legacy_wordpress_version_and_package_actions_use_active_product_release(): void
    {
        Storage::fake('local');
        $product = Product::create(['slug' => 'dooplay', 'license_product_slug' => 'dooplay', 'type' => 'theme', 'name' => 'Dooplay', 'status' => 'active']);
        $plainKey = 'RZK-LEGACY-KEY';
        $license = License::create(['product_id' => $product->id, 'key_hash' => hash('sha256', $plainKey), 'key_prefix' => 'RZK-LEGACY', 'status' => 'active', 'activation_limit' => 1]);
        LicenseActivation::create(['license_id' => $license->id, 'site_hash' => hash('sha256', 'shop.example.com'), 'site_host' => 'shop.example.com', 'environment' => 'production', 'activated_at' => now()]);
        $bytes = 'private-dooplay-package';
        Storage::disk('local')->put('product-packages/legacy.zip', $bytes);
        ProductRelease::create(['product_id' => $product->id, 'version' => '2.0.0', 'channel' => 'stable', 'package_disk' => 'local', 'package_path' => 'product-packages/legacy.zip', 'sha256' => hash('sha256', $bytes), 'package_size' => strlen($bytes), 'release_notes' => 'Compatibility update', 'published_at' => now()]);

        $query = http_build_query(['edd_action'=>'get_version','license'=>$plainKey,'url'=>'https://shop.example.com']);
        $metadata = $this->get('/?' . $query)->assertOk()->assertJsonPath('new_version', '2.0.0')->assertJsonPath('changelog', 'Compatibility update')->json();
        $this->assertStringContainsString('/api/v1/legacy-package?', $metadata['package']);
        $this->assertStringNotContainsString($plainKey, $metadata['package']);
        $signedDownload = parse_url($metadata['package'], PHP_URL_PATH) . '?' . parse_url($metadata['package'], PHP_URL_QUERY);
        $this->get($signedDownload)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('content-disposition');
        parse_str((string) parse_url($metadata['package'], PHP_URL_QUERY), $signedQuery);
        $signedQuery['release_id'] = 999;
        $this->get(parse_url($metadata['package'], PHP_URL_PATH) . '?' . http_build_query($signedQuery))->assertForbidden();
        $license->activations()->firstOrFail()->delete();
        $this->get($signedDownload)->assertForbidden();
        $this->get('/?' . http_build_query(['edd_action'=>'get_version','license'=>$plainKey,'url'=>'https://other.example.com']))->assertForbidden();
    }

    public function test_legacy_theme_updates_return_each_next_release_in_order(): void
    {
        Storage::fake('local');
        $product = Product::create(['slug' => 'zetaflix', 'license_product_slug' => 'zetaflix', 'type' => 'theme', 'name' => 'ZetaFlix', 'status' => 'active']);
        $plainKey = 'RZK-ZETA-SEQUENCE';
        $license = License::create(['product_id' => $product->id, 'key_hash' => hash('sha256', $plainKey), 'key_prefix' => 'RZK-ZETA', 'status' => 'active', 'activation_limit' => 1]);
        LicenseActivation::create(['license_id' => $license->id, 'site_hash' => hash('sha256', 'zetaflix.example.com'), 'site_host' => 'zetaflix.example.com', 'environment' => 'production', 'activated_at' => now()]);

        foreach (['1.4.9', '1.4.10', '1.4.11'] as $version) {
            $bytes = 'zetaflix-package-' . $version;
            $path = 'product-packages/zetaflix/' . $version . '.zip';
            Storage::disk('local')->put($path, $bytes);
            ProductRelease::create([
                'product_id' => $product->id,
                'version' => $version,
                'channel' => 'stable',
                'package_disk' => 'local',
                'package_path' => $path,
                'sha256' => hash('sha256', $bytes),
                'package_size' => strlen($bytes),
                'published_at' => now(),
            ]);
        }

        $nextVersion = function (string $currentVersion) use ($plainKey): string {
            return $this->postJson('/', [
                'edd_action' => 'get_version',
                'license' => $plainKey,
                'product' => 'zetaflix',
                'current_version' => $currentVersion,
                'url' => 'https://zetaflix.example.com',
            ])->assertOk()->json('new_version');
        };

        $this->assertSame('1.4.10', $nextVersion('1.4.9'));
        $this->assertSame('1.4.11', $nextVersion('1.4.10'));
        $this->postJson('/', [
            'edd_action' => 'get_version',
            'license' => $plainKey,
            'product' => 'zetaflix',
            'current_version' => '1.4.11',
            'url' => 'https://zetaflix.example.com',
        ])->assertNotFound()->assertJsonPath('error', 'release_not_found');
    }

    public function test_companion_legacy_actions_return_metadata_and_verified_zip(): void
    {
        $product = Product::create(['slug'=>'dooplay','license_product_slug'=>'dooplay','type'=>'theme','name'=>'Dooplay','status'=>'active']);
        $key='RZK-COMPANION-KEY';
        $license=License::create(['product_id'=>$product->id,'key_hash'=>hash('sha256',$key),'key_prefix'=>'RZK-COMPANION','status'=>'active','activation_limit'=>1]);
        LicenseActivation::create(['license_id'=>$license->id,'site_hash'=>hash('sha256','shop.example.com'),'site_host'=>'shop.example.com','environment'=>'production','activated_at'=>now()]);
        $zipBytes='companion-zip-fixture';
        $sha=hash('sha256',$zipBytes);
        config(['services.rzkstore.companion_repository'=>'RZKCore/dooplay_by_rzkcore','services.rzkstore.companion_token'=>'private-test-token']);
        Http::fake([
            'api.github.com/repos/RZKCore/dooplay_by_rzkcore/releases/latest' => Http::response(['tag_name'=>'v2.5.11','prerelease'=>false,'assets'=>[['name'=>'rzk-dooplay-companion-2.5.11.zip','url'=>'https://api.github.com/repos/RZKCore/dooplay_by_rzkcore/releases/assets/123','size'=>strlen($zipBytes),'digest'=>'sha256:'.$sha]]]),
            'api.github.com/repos/RZKCore/dooplay_by_rzkcore/releases/assets/123' => Http::response($zipBytes),
        ]);

        $query=['edd_action'=>'get_companion_version','license'=>$key,'url'=>'https://shop.example.com'];
        $this->get('/?'.http_build_query($query))->assertOk()->assertJsonPath('version','2.5.11')->assertJsonPath('sha256',$sha)->assertJsonPath('slug','rzk-dooplay-companion');
        $query['edd_action']='download_companion_package';
        $this->post('/',$query)->assertOk()->assertHeader('Content-Type','application/zip')->assertHeader('Cache-Control','no-store, private')->assertSee($zipBytes,false);
        $query['url']='https://other.example.com';
        $this->post('/',$query)->assertForbidden()->assertJsonPath('error','invalid_license');
    }

    public function test_license_api_activates_idempotently_enforces_limit_and_deactivates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create(['slug' => 'dooplay', 'license_product_slug' => 'dooplay', 'type' => 'theme', 'name' => 'Dooplay', 'status' => 'active']);
        $plainKey = 'RZK-TEST-KEY';
        $license = License::create(['product_id' => $product->id, 'key_hash' => hash('sha256', $plainKey), 'key_prefix' => 'RZK-TEST', 'status' => 'active', 'activation_limit' => 1]);

        $activate = fn (string $site) => $this->postJson('/license-api', ['edd_action' => 'activate_license', 'license' => $plainKey, 'url' => $site]);
        $activate('https://one.example.com')->assertOk()->assertJsonPath('license', 'valid')->assertJsonPath('site_count', 1);
        $activate('https://one.example.com')->assertOk()->assertJsonPath('site_count', 1);
        $activate('https://two.example.com')->assertOk()->assertJsonPath('error', 'no_activations_left');

        $this->postJson('/license-api', ['action' => 'check_license', 'license' => $plainKey, 'url' => 'one.example.com'])
            ->assertOk()->assertJsonPath('license', 'valid')->assertJsonPath('activations_left', 0)->assertJsonPath('customer_name', 'RZK Store');
        $this->postJson('/license-api', ['action' => 'deactivate_license', 'license' => $plainKey, 'url' => 'one.example.com'])
            ->assertOk()->assertJsonPath('license', 'deactivated')->assertJsonPath('site_count', 0);
        $this->assertDatabaseHas('license_events', ['license_id' => $license->id, 'action' => 'activate_license', 'result' => 'valid']);
        $this->assertDatabaseMissing('license_activations', ['license_id' => $license->id]);
    }

    public function test_admin_can_issue_license_once_and_revoke_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create(['slug' => 'dooplay', 'license_product_slug' => 'dooplay', 'type' => 'theme', 'name' => 'Dooplay', 'status' => 'active']);

        $this->actingAs($admin)->post('/admin/licenses', ['product_id' => $product->id, 'activation_limit' => 2])
            ->assertRedirect('/admin/licenses')->assertSessionHas('issued_license_once');
        $license = License::firstOrFail();
        $this->assertSame(64, strlen($license->key_hash));

        $this->actingAs($admin)->post("/admin/licenses/{$license->id}/status", ['status' => 'revoked', 'reason' => 'Encerramento solicitado pelo cliente'])
            ->assertRedirect(route('admin.licenses.show', $license));
        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'status' => 'revoked']);

        $this->actingAs($admin)->post("/admin/licenses/{$license->id}/status", ['status' => 'active', 'reason' => 'Tentativa de reativar licença revogada'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'status' => 'revoked']);
    }

    public function test_updates_page_checks_signed_github_release_but_does_not_install(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $keypair = sodium_crypto_sign_keypair();
        $secret = sodium_crypto_sign_secretkey($keypair);
        $public = sodium_crypto_sign_publickey($keypair);
        $temp = tempnam(sys_get_temp_dir(), 'rzk-release-test');
        $zip = new \ZipArchive();
        $zip->open($temp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('app/file.php', '<?php');
        $zip->close();
        $manifest = ['schema'=>1,'version'=>'1.0.0','channel'=>'stable','php'=>'>=8.3','asset'=>'rzkstore-rc.zip','size'=>filesize($temp),'sha256'=>hash_file('sha256',$temp),'files'=>['app/file.php']];
        $canonical = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $signature = base64_encode(sodium_crypto_sign_detached($canonical, $secret));
        @unlink($temp);
        config(['services.rzkstore.repository'=>'RZKCore/rzkstore','services.rzkstore.token'=>'test-token','services.rzkstore.public_key'=>base64_encode($public)]);
        Http::fake([
            'api.github.com/repos/RZKCore/rzkstore/releases/latest' => Http::response(['tag_name'=>'v1.0.0','body'=>'RC notes','assets'=>[
                ['name'=>'rzkstore.manifest.json','browser_download_url'=>'https://github.com/RZKCore/rzkstore/releases/download/rc/rzkstore.manifest.json'],
                ['name'=>'rzkstore.manifest.json.sig','browser_download_url'=>'https://github.com/RZKCore/rzkstore/releases/download/rc/rzkstore.manifest.json.sig'],
                ['name'=>'rzkstore-rc.zip','size'=>$manifest['size'],'browser_download_url'=>'https://github.com/RZKCore/rzkstore/releases/download/rc/rzkstore-rc.zip'],
            ]]),
            '*/rzkstore.manifest.json' => Http::response($manifest),
            '*/rzkstore.manifest.json.sig' => Http::response($signature),
            '*/rzkstore-rc.zip' => Http::response(file_get_contents($this->makeSignedTestZip($manifest, $secret))),
        ]);

        $this->actingAs($admin)->get('/admin/updates')->assertOk()->assertSee('Assinatura:')->assertSee('Instalação desativada pela configuração da hospedagem');
    }

    private function makeSignedTestZip(array $manifest, string $secret): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rzk-package');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('app/file.php', '<?php');
        $zip->close();
        return $path;
    }
}



