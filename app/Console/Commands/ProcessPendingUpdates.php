<?php

namespace App\Console\Commands;

use App\Support\ReleaseSimulationProcessor;
use App\Support\ScriptUpdateProcessor;
use Illuminate\Console\Command;

class ProcessPendingUpdates extends Command
{
    protected $signature = 'rzkstore:update:worker';
    protected $description = 'Processa uma atualização ou simulação pendente sem iniciar o scheduler do Laravel.';

    public function handle(ScriptUpdateProcessor $updates, ReleaseSimulationProcessor $simulations): int
    {
        $run = $updates->processNext();
        if ($run) {
            $this->line("Atualização #{$run->id}: {$run->status}" . ($run->failure_summary ? ' — ' . $run->failure_summary : ''));

            return $run->status === 'success' ? self::SUCCESS : self::FAILURE;
        }

        $run = $simulations->processNext();
        if ($run) {
            $this->line("Simulação #{$run->id}: {$run->status}" . ($run->failure_summary ? ' — ' . $run->failure_summary : ''));

            return $run->status === 'success' ? self::SUCCESS : self::FAILURE;
        }

        $this->info('Nenhuma atualização ou simulação na fila (ou outra execução está usando o bloqueio).');

        return self::SUCCESS;
    }
}
