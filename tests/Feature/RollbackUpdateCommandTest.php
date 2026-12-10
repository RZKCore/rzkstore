<?php

namespace Tests\Feature;

use App\Models\UpdateRun;
use App\Support\ReleaseInstaller;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use ZipArchive;

class RollbackUpdateCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private string $private;

    private string $zipPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rzk-rollback-root-'.bin2hex(random_bytes(6));
        $this->private = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rzk-rollback-private-'.bin2hex(random_bytes(6));
        foreach ([$this->root.'/app', $this->root.'/bootstrap', $this->root.'/public', $this->root.'/vendor', $this->private] as $directory) {
            mkdir($directory, 0700, true);
        }
        file_put_contents($this->root.'/app/example.php', 'old version');

        $this->zipPath = $this->private.'/release.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $files = [
            'artisan' => "<?php echo 'artisan';",
            'bootstrap/app.php' => "<?php return true;",
            'public/index.php' => "<?php echo 'public';",
            'vendor/autoload.php' => "<?php return true;",
            'app/example.php' => 'new version',
        ];
        foreach ($files as $path => $contents) $zip->addFromString($path, $contents);
        $zip->close();
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
        $this->removeTree($this->private);
        parent::tearDown();
    }

    public function test_rollback_is_recorded_as_complete_only_after_the_site_leaves_maintenance(): void
    {
        $run = $this->updateRun();
        $installer = $this->installerWithBackup($run->id);
        $this->app->instance(ReleaseInstaller::class, $installer);
        $console = $this->app->make(ConsoleKernel::class);

        Artisan::shouldReceive('call')->ordered()->with('down', ['--retry' => 60])->andReturn(0);
        Artisan::shouldReceive('call')->ordered()->with('optimize:clear')->andReturn(0);
        Artisan::shouldReceive('call')->ordered()->with('up')->andReturn(0);

        $this->assertSame(0, $console->call('rzkstore:update:rollback', ['run_id' => (string) $run->id]));

        $this->assertSame('old version', file_get_contents($this->root.'/app/example.php'));
        $this->assertSame('rolled_back', $run->fresh()->status);
        $this->assertNull($run->fresh()->failure_summary);
    }

    public function test_failed_exit_from_maintenance_is_recorded_and_keeps_the_run_from_claiming_successful_rollback(): void
    {
        $run = $this->updateRun();
        $installer = $this->installerWithBackup($run->id);
        $this->app->instance(ReleaseInstaller::class, $installer);
        $console = $this->app->make(ConsoleKernel::class);

        Artisan::shouldReceive('call')->ordered()->with('down', ['--retry' => 60])->andReturn(0);
        Artisan::shouldReceive('call')->ordered()->with('optimize:clear')->andReturn(0);
        Artisan::shouldReceive('call')->ordered()->with('up')->andReturn(1);

        $this->assertSame(1, $console->call('rzkstore:update:rollback', ['run_id' => (string) $run->id]));

        $this->assertSame('rollback_failed', $run->fresh()->status);
        $this->assertStringContainsString('não foi possível sair do modo de manutenção', (string) $run->fresh()->failure_summary);
        $this->assertSame('old version', file_get_contents($this->root.'/app/example.php'));
    }

    private function updateRun(): UpdateRun
    {
        return UpdateRun::create([
            'target_type' => 'script',
            'from_version' => '0.1.3-rc.10',
            'to_version' => '0.1.3-rc.11',
            'status' => 'success',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }

    private function installerWithBackup(int $runId): ReleaseInstaller
    {
        $installer = new ReleaseInstaller($this->root, $this->private);
        $installer->install($this->zipPath, [
            'version' => '0.1.3-rc.11',
            'files' => ['artisan', 'bootstrap/app.php', 'public/index.php', 'vendor/autoload.php', 'app/example.php'],
        ], static function (): void {}, (string) $runId);

        return $installer;
    }

    private function removeTree(string $directory): void
    {
        if (! is_dir($directory)) return;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        @rmdir($directory);
    }
}
