<?php

namespace App\Console\Commands;

use App\Models\UpdateRun;
use App\Support\ReleaseInstaller;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;

class RollbackUpdate extends Command
{
    protected $signature = 'rzkstore:update:rollback {run_id : ID exibido no histórico de atualizações}';
    protected $description = 'Restaura os arquivos do RZKStore a partir do backup privado de uma atualização.';

    public function handle(ReleaseInstaller $installer): int
    {
        $run = UpdateRun::whereKey((int) $this->argument('run_id'))
            ->where('target_type', 'script')
            ->whereIn('status', ['running', 'success', 'failed'])
            ->first();
        if (! $run) {
            $this->error('Atualização não encontrada ou não elegível para reversão.');
            return self::FAILURE;
        }

        $maintenanceEnabled = false;
        try {
            $installer->assertRollbackAvailable((string) $run->id);
            if (Artisan::call('down', ['--retry' => 60]) !== 0) {
                throw new RuntimeException('Não foi possível ativar o modo de manutenção antes da reversão.');
            }
            $maintenanceEnabled = true;

            $result = $installer->rollback((string) $run->id);
            if (Artisan::call('optimize:clear') !== 0) {
                throw new RuntimeException('Os arquivos foram restaurados, mas não foi possível limpar os caches. O site continuará em manutenção.');
            }
            $run->update(['status' => 'rolled_back', 'finished_at' => now()]);
            if (Artisan::call('up') !== 0) {
                throw new RuntimeException('Os arquivos foram restaurados, mas não foi possível sair do modo de manutenção.');
            }
            $maintenanceEnabled = false;

            $this->info("Arquivos restaurados: {$result['restored_files']}. Backup: {$result['backup_id']}.");
            $this->warn('Se as migrações de banco foram iniciadas, restaure também o backup do banco pelo DirectAdmin.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            if ($maintenanceEnabled) {
                $this->error('O site foi mantido em modo de manutenção para evitar atender solicitações com arquivos parcialmente restaurados. Corrija a causa e confirme os arquivos e o banco antes de executar php artisan up.');
            }
            return self::FAILURE;
        }
    }
}
