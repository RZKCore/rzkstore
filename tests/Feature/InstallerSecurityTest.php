<?php

namespace Tests\Feature;

use Tests\TestCase;

class InstallerSecurityTest extends TestCase
{
    public function test_installer_reports_sodium_requirement(): void
    {
        $this->get('/install')->assertOk()->assertSee('Sodium');
    }

    public function test_installer_is_blocked_when_the_persistent_lock_exists(): void
    {
        $lock = storage_path('app/installed.lock');
        $previousLock = is_file($lock) ? file_get_contents($lock) : null;
        @mkdir(dirname($lock), 0775, true);
        file_put_contents($lock, 'installed test');

        try {
            $this->get('/install')->assertNotFound();
            $this->post('/install', [])->assertNotFound();
        } finally {
            if ($previousLock === null) {
                @unlink($lock);
            } else {
                file_put_contents($lock, $previousLock);
            }
        }
    }

    public function test_invalid_install_submission_does_not_write_environment_or_install_lock(): void
    {
        $lock = storage_path('app/installed.lock');
        $environment = base_path('.env');
        $previousLock = is_file($lock) ? file_get_contents($lock) : null;
        $previousEnvironment = is_file($environment) ? file_get_contents($environment) : null;

        try {
            @unlink($lock);
            $this->from('/install')->post('/install', [])->assertSessionHasErrors(['app_name', 'admin_password']);
            $this->assertFileDoesNotExist($lock);
            $this->assertSame($previousEnvironment, is_file($environment) ? file_get_contents($environment) : null);
        } finally {
            if ($previousLock !== null) {
                file_put_contents($lock, $previousLock);
            }
            if ($previousEnvironment !== null) {
                file_put_contents($environment, $previousEnvironment);
            }
        }
    }
}
