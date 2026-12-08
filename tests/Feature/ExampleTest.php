<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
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
}
