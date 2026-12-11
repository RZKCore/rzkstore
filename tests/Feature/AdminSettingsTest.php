<?php

namespace Tests\Feature;

use App\Models\AdminAuditEvent;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_runtime_update_and_smtp_settings_with_encrypted_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Configurações do sistema')
            ->assertSee('Atualizador de releases')
            ->assertSee('Chave privada de assinatura')
            ->assertDontSee('ghp-online-settings-secret');

        $token = 'ghp-online-settings-secret';
        $password = 'smtp-online-settings-secret';

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'application_name' => 'RZKStore Test',
            'application_url' => 'https://store.example.com',
            'timezone' => 'America/Sao_Paulo',
            'admin_locale' => 'en',
            'repository' => 'Example/private-store',
            'channel' => 'rc',
            'github_token' => $token,
            'updater_enabled' => '1',
            'mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '587',
            'mail_username' => 'mailer@example.com',
            'mail_password' => $password,
            'mail_security' => 'tls',
            'mail_from_address' => 'no-reply@example.com',
            'mail_from_name' => 'RZKStore',
        ])->assertRedirect();

        $this->assertSame('Example/private-store', config('services.rzkstore.repository'));
        $this->assertSame('RZKStore Test', config('app.name'));
        $this->assertSame('https://store.example.com', config('app.url'));
        $this->assertSame('America/Sao_Paulo', config('app.timezone'));
        $this->assertSame('en', config('services.rzkstore.admin_locale'));
        $this->assertSame('rc', config('services.rzkstore.update_channel'));
        $this->assertTrue((bool) config('services.rzkstore.updater_enabled'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertSame($password, config('mail.mailers.smtp.password'));
        $this->assertSame($token, config('services.rzkstore.token'));

        foreach (['updates.github_token' => $token, 'mail.password' => $password] as $key => $secret) {
            $stored = SystemSetting::where('setting_key', $key)->firstOrFail();
            $this->assertSame($secret, $stored->value);
            $this->assertStringNotContainsString($secret, $stored->getRawOriginal('value'));
        }

        $event = AdminAuditEvent::where('action', 'admin.settings.update')->firstOrFail();
        $this->assertStringNotContainsString($token, json_encode($event->metadata));
        $this->assertStringNotContainsString($password, json_encode($event->metadata));
    }

    public function test_blank_secrets_keep_existing_values_and_clear_flags_remove_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SystemSetting::write('updates.github_token', 'existing-github-token');
        SystemSetting::write('mail.password', 'existing-smtp-password');
        $this->actingAs($admin);

        $this->post(route('admin.settings.update'), $this->validSettings())->assertRedirect();
        $this->assertSame('existing-github-token', config('services.rzkstore.token'));
        $this->assertSame('existing-smtp-password', config('mail.mailers.smtp.password'));

        $this->post(route('admin.settings.update'), [...$this->validSettings(), 'clear_github_token' => '1', 'clear_mail_password' => '1'])
            ->assertRedirect();
        $this->assertSame('', config('services.rzkstore.token'));
        $this->assertSame('', config('mail.mailers.smtp.password'));
    }

    public function test_admin_can_send_a_test_message_to_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SystemSetting::write('mail.mailer', 'smtp');
        Mail::fake();

        $this->actingAs($admin)->post(route('admin.settings.mail-test'))
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_settings_are_admin_only_and_do_not_allow_changing_the_release_trust_key(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('admin.settings'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $originalKey = config('services.rzkstore.public_key');
        $this->actingAs($admin)->post(route('admin.settings.update'), [...$this->validSettings(), 'public_key' => 'attacker-key'])
            ->assertRedirect();
        $this->assertSame($originalKey, config('services.rzkstore.public_key'));
    }

    private function validSettings(): array
    {
        return [
            'application_name' => 'RZKStore',
            'application_url' => 'https://store.example.com',
            'timezone' => 'UTC',
            'admin_locale' => 'pt_BR',
            'repository' => 'RZKCore/rzkstore',
            'channel' => 'stable',
            'mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '587',
            'mail_username' => 'mailer@example.com',
            'mail_security' => 'tls',
            'mail_from_address' => 'no-reply@example.com',
            'mail_from_name' => 'RZKStore',
        ];
    }

    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
        parent::tearDown();
    }
}
