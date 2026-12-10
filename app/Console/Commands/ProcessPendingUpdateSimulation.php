<?php

namespace App\Console\Commands;

use App\Support\ReleaseSimulationProcessor;
use Illuminate\Console\Command;

class ProcessPendingUpdateSimulation extends Command
{
    protected $signature = 'rzkstore:update:simulate:process';
    protected $description = 'Valida um pacote de atualização sem substituir arquivos nem executar migrações.';

    public function handle(ReleaseSimulationProcessor $processor): int
    {
        $run = $processor->processNext();
        if (! $run) return self::SUCCESS;

        $this->line("Simulação #{$run->id}: {$run->status}" . ($run->failure_summary ? ' — ' . $run->failure_summary : ''));
        return $run->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}
