<?php

namespace App\Console\Commands;

use App\Support\ScriptUpdateProcessor;
use Illuminate\Console\Command;

class ProcessPendingUpdate extends Command
{
    protected $signature = 'rzkstore:update:process';
    protected $description = 'Processa uma atualização RZKStore solicitada pelo painel, fora da requisição web.';

    public function handle(ScriptUpdateProcessor $processor): int
    {
        $run = $processor->processNext();
        if (! $run) {
            $this->info('Nenhuma atualização na fila (ou outra execução está usando o bloqueio).');
            return self::SUCCESS;
        }
        $this->line("Atualização #{$run->id}: {$run->status}" . ($run->failure_summary ? ' — ' . $run->failure_summary : ''));
        return $run->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}
