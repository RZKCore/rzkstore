<?php

namespace Tests\Unit;

use App\Support\ReleaseInstaller;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

class ReleaseInstallerTest extends TestCase
{
    private string $root;

    private string $private;

    private string $zipPath;

    private array $manifest;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('zip')) self::markTestSkipped('ZIP extension unavailable.');

        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rzk-app-' . bin2hex(random_bytes(6));
        $this->private = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rzk-private-' . bin2hex(random_bytes(6));
        mkdir($this->root, 0700, true);
        mkdir($this->private, 0700, true);
        foreach (['app', 'bootstrap', 'public', 'vendor', 'storage/app'] as $directory) mkdir($this->root . '/' . $directory, 0700, true);
        file_put_contents($this->root . '/.env', 'SECRET=preserve');
        file_put_contents($this->root . '/app/example.php', 'old code');
        file_put_contents($this->root . '/storage/app/private.txt', 'persistent data');

        $this->zipPath = $this->private . '/release.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $files = [
            'artisan' => "<?php echo 'artisan';",
            'bootstrap/app.php' => "<?php return true;",
            'public/index.php' => "<?php echo 'public';",
            'vendor/autoload.php' => "<?php return true;",
            'app/example.php' => 'new code',
            'app/new.php' => 'new file',
            '.env' => 'SECRET=must-not-overwrite',
            'storage/app/private.txt' => 'must-not-overwrite',
        ];
        foreach ($files as $path => $contents) $zip->addFromString($path, $contents);
        $zip->close();
        $this->manifest = ['version' => '1.0.1', 'files' => array_keys($files)];
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
        $this->removeTree($this->private);
        parent::tearDown();
    }

    public function test_install_preserves_environment_and_persistent_storage_and_can_roll_back(): void
    {
        $installer = new ReleaseInstaller($this->root, $this->private);
        $result = $installer->install($this->zipPath, $this->manifest, static function (): void {}, '17');

        self::assertSame('new code', file_get_contents($this->root . '/app/example.php'));
        self::assertSame('new file', file_get_contents($this->root . '/app/new.php'));
        self::assertSame('SECRET=preserve', file_get_contents($this->root . '/.env'));
        self::assertSame('persistent data', file_get_contents($this->root . '/storage/app/private.txt'));
        self::assertSame('1.0.1', trim((string) file_get_contents($this->private . '/rzkstore-version')));
        self::assertSame('run-17', $result['backup_id']);

        $installer->assertRollbackAvailable('17');
        $rollback = $installer->rollback('17');
        self::assertSame('old code', file_get_contents($this->root . '/app/example.php'));
        self::assertFileDoesNotExist($this->root . '/app/new.php');
        self::assertFileDoesNotExist($this->private . '/rzkstore-version');
        self::assertSame(6, $rollback['restored_files']);
    }

    public function test_rollback_preflight_rejects_an_incomplete_backup_before_changing_files(): void
    {
        $installer = new ReleaseInstaller($this->root, $this->private);
        $installer->install($this->zipPath, $this->manifest, static function (): void {}, '19');
        unlink($this->private . '/update-backups/run-19/app/example.php');

        try {
            $installer->assertRollbackAvailable('19');
            self::fail('Expected incomplete backup to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('incompleto', $exception->getMessage());
        }

        self::assertSame('new code', file_get_contents($this->root . '/app/example.php'));
    }

    public function test_failed_post_install_step_restores_application_files(): void
    {
        $installer = new ReleaseInstaller($this->root, $this->private);
        try {
            $installer->install($this->zipPath, $this->manifest, static function (): void {
                throw new RuntimeException('migration failed');
            }, '18');
            self::fail('Expected installation failure.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('migration failed', $exception->getMessage());
            self::assertStringContainsString('restaure', $exception->getMessage());
        }

        self::assertSame('old code', file_get_contents($this->root . '/app/example.php'));
        self::assertFileDoesNotExist($this->root . '/app/new.php');
        self::assertSame('SECRET=preserve', file_get_contents($this->root . '/.env'));
    }

    private function removeTree(string $directory): void
    {
        if (! is_dir($directory)) return;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        @rmdir($directory);
    }
}
