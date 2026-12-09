<?php

namespace App\Console\Commands;

use App\Models\UpdateRun;
use App\Support\ReleaseInstaller;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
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

        try {
            $result = $installer->rollback((string) $run->id);
            Artisan::call('optimize:clear');
            Artisan::call('up');
            $run->update(['status' => 'rolled_back', 'finished_at' => now()]);
            $this->info("Arquivos restaurados: {$result['restored_files']}. Backup: {$result['backup_id']}.");
            $this->warn('Se as migrações de banco foram iniciadas, restaure também o backup do banco pelo DirectAdmin.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
