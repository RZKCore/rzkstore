<?php

namespace Tests\Unit;

use App\Support\ReleaseManifest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ReleaseManifestTest extends TestCase
{
    private string $tempDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rzk-release-' . bin2hex(random_bytes(6));
        mkdir($this->tempDirectory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) unlink($file);
        rmdir($this->tempDirectory);
        parent::tearDown();
    }

    public function test_manifest_signature_verifies_and_rejects_modified_package_and_metadata(): void
    {
        if (! extension_loaded('zip') || ! extension_loaded('sodium')) self::markTestSkipped('ZIP/Sodium unavailable.');
        $zipPath = $this->tempDirectory . '/release.zip';
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('app.txt', 'release bytes');
        $zip->close();
        $keypair = sodium_crypto_sign_keypair();
        $secretPath = $this->tempDirectory . '/secret.key';
        file_put_contents($secretPath, base64_encode(sodium_crypto_sign_secretkey($keypair)));
        $public = base64_encode(sodium_crypto_sign_publickey($keypair));

        $service = new ReleaseManifest();
        $signed = $service->create($zipPath, '1.0.0-rc.1', 'rc', $secretPath);
        self::assertTrue($service->verify($signed['manifest'], $signed['signature'], $zipPath, $public));
        $tampered = $signed['manifest'];
        $tampered['channel'] = 'stable';
        self::assertFalse($service->verify($tampered, $signed['signature'], $zipPath, $public));
        file_put_contents($zipPath, 'changed');
        self::assertFalse($service->verify($signed['manifest'], $signed['signature'], $zipPath, $public));
    }

    public function test_manifest_rejects_zip_path_traversal(): void
    {
        if (! extension_loaded('zip') || ! extension_loaded('sodium')) self::markTestSkipped('ZIP/Sodium unavailable.');
        $zipPath = $this->tempDirectory . '/unsafe.zip';
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('../outside.txt', 'unsafe');
        $zip->close();
        $keypair = sodium_crypto_sign_keypair();
        $secretPath = $this->tempDirectory . '/secret.key';
        file_put_contents($secretPath, base64_encode(sodium_crypto_sign_secretkey($keypair)));

        $this->expectException(RuntimeException::class);
        (new ReleaseManifest())->create($zipPath, '1.0.0', 'stable', $secretPath);
    }
}
