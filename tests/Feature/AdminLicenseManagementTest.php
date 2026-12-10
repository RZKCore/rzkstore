<?php

namespace Tests\Feature;

use App\Models\AdminAuditEvent;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLicenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspending_a_license_preserves_activations_and_audits_before_and_after(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $license = $this->makeLicense();
        $activation = $this->makeActivation($license, 'one.example.com');

        $this->actingAs($admin)->post(route('admin.licenses.status', $license), [
            'status' => 'suspended',
            'reason' => 'Acesso pausado a pedido do cliente',
        ])->assertRedirect(route('admin.licenses.show', $license));

        $this->assertDatabaseHas('license_activations', ['id' => $activation->id, 'license_id' => $license->id]);
        $event = AdminAuditEvent::where('action', 'admin.licenses.status')->firstOrFail();
        $this->assertSame('active', $event->metadata['before']['status']);
        $this->assertSame('suspended', $event->metadata['after']['status']);
        $this->assertContains('status', $event->metadata['changed_fields']);
        $this->assertSame('Acesso pausado a pedido do cliente', $event->metadata['reason']);
    }

    public function test_releasing_one_activation_preserves_other_domains_and_audits_the_domain(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $license = $this->makeLicense(2);
        $released = $this->makeActivation($license, 'old.example.com');
        $preserved = $this->makeActivation($license, 'current.example.com');

        $this->actingAs($admin)->post(route('admin.licenses.activations.release', [$license, $released]), [
            'reason' => 'Cliente mudou para o novo domínio',
        ])->assertRedirect(route('admin.licenses.show', $license));

        $this->assertDatabaseMissing('license_activations', ['id' => $released->id]);
        $this->assertDatabaseHas('license_activations', ['id' => $preserved->id, 'license_id' => $license->id]);
        $event = AdminAuditEvent::where('action', 'admin.licenses.activations.release')->firstOrFail();
        $this->assertSame('old.example.com', $event->metadata['site_host']);
        $this->assertSame($released->id, $event->metadata['activation_id']);
    }

    public function test_editing_an_expired_license_can_preserve_its_expiration_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $license = $this->makeLicense();
        $expiredAt = now()->subDays(30)->startOfDay();
        $license->update(['expires_at' => $expiredAt]);

        $this->actingAs($admin)->post(route('admin.licenses.update', $license), [
            'customer_name' => 'Cliente atualizado',
            'customer_email' => 'cliente@example.com',
            'activation_limit' => 1,
            'expires_at' => $expiredAt->toDateString(),
            'reason' => 'Atualização dos dados cadastrais',
        ])->assertRedirect(route('admin.licenses.show', $license));

        $this->assertDatabaseHas('licenses', [
            'id' => $license->id,
            'customer_name' => 'Cliente atualizado',
            'expires_at' => $expiredAt->toDateTimeString(),
        ]);
    }

    private function makeLicense(int $limit = 1): License
    {
        $product = Product::create([
            'slug' => 'license-test-product',
            'license_product_slug' => 'license-test-product',
            'type' => 'theme',
            'name' => 'License Test Product',
            'status' => 'active',
        ]);

        return License::create([
            'product_id' => $product->id,
            'key_hash' => hash('sha256', uniqid('', true)),
            'key_prefix' => 'RZK-LIC-TEST',
            'status' => 'active',
            'activation_limit' => $limit,
        ]);
    }

    private function makeActivation(License $license, string $host): LicenseActivation
    {
        return LicenseActivation::create([
            'license_id' => $license->id,
            'site_hash' => hash('sha256', $host),
            'site_host' => $host,
            'environment' => 'production',
            'activated_at' => now(),
            'last_checked_at' => now(),
        ]);
    }
}
