<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminPasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private string $installLock;

    private ?string $previousLock = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installLock = storage_path('app/installed.lock');
        $this->previousLock = is_file($this->installLock) ? file_get_contents($this->installLock) : null;
        @mkdir(dirname($this->installLock), 0775, true);
        file_put_contents($this->installLock, 'test');
    }

    protected function tearDown(): void
    {
        if ($this->previousLock === null) {
            @unlink($this->installLock);
        } else {
            file_put_contents($this->installLock, $this->previousLock);
        }

        parent::tearDown();
    }

    public function test_recovery_screen_is_linked_from_login(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Enviar instruções');
    }

    public function test_only_admins_receive_reset_notifications_and_response_does_not_disclose_accounts(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $adminResponse = $this->post(route('password.email'), ['email' => $admin->email]);
        $customerResponse = $this->post(route('password.email'), ['email' => $customer->email]);
        $unknownResponse = $this->post(route('password.email'), ['email' => 'unknown@example.test']);

        $genericMessage = 'Se a conta de administrador existir, enviaremos instruções para redefinir a senha.';
        $adminResponse->assertRedirect()->assertSessionHas('status', $genericMessage);
        $customerResponse->assertRedirect()->assertSessionHas('status', $genericMessage);
        $unknownResponse->assertRedirect()->assertSessionHas('status', $genericMessage);
        Notification::assertSentTo($admin, ResetPassword::class);
        Notification::assertNotSentTo($customer, ResetPassword::class);
    }

    public function test_admin_can_reset_password_once_and_remember_token_is_rotated(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'old-admin-password']);
        $oldRememberToken = $admin->remember_token;
        $token = Password::broker()->createToken($admin);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'new-secure-admin-password',
            'password_confirmation' => 'new-secure-admin-password',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $admin->refresh();
        $this->assertTrue(Hash::check('new-secure-admin-password', $admin->password));
        $this->assertNotSame($oldRememberToken, $admin->remember_token);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'another-secure-admin-password',
            'password_confirmation' => 'another-secure-admin-password',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-secure-admin-password', $admin->fresh()->password));
    }

    public function test_customer_cannot_use_password_recovery_to_change_account_password(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'password' => 'old-customer-password']);
        $token = Password::broker()->createToken($customer);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'new-secure-customer-password',
            'password_confirmation' => 'new-secure-customer-password',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-customer-password', $customer->fresh()->password));
    }
}
