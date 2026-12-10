<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpdateRun extends Model
{
    protected $fillable = ['product_id', 'target_type', 'from_version', 'to_version', 'status', 'stage', 'package_sha256', 'failure_summary', 'started_by', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getStageLabelAttribute(): string
    {
        return match ($this->stage ?: $this->status) {
            'queued' => 'Aguardando processamento',
            'checking_release' => 'Consultando release',
            'downloading_package' => 'Baixando pacote',
            'verifying_package' => 'Verificando assinatura e arquivos',
            'package_verified' => 'Pacote verificado',
            'starting_maintenance' => 'Ativando modo de manutenção',
            'preparing_backup' => 'Preparando backup dos arquivos',
            'applying_files' => 'Aplicando arquivos',
            'clearing_caches' => 'Limpando caches',
            'running_migrations' => 'Atualizando banco de dados',
            'health_check' => 'Verificando aplicação',
            'completed' => 'Concluída',
            'success' => 'Concluída',
            'failed' => 'Falhou',
            'preparing_rollback' => 'Preparando reversão',
            'restoring_files' => 'Restaurando arquivos',
            'rolled_back' => 'Revertida',
            'rollback_failed' => 'Falha na reversão',
            'inspecting_package' => 'Validando pacote sem instalar',
            'simulation_passed' => 'Simulação aprovada (sem alterações)',
            'simulation_failed' => 'Simulação encontrou um bloqueio',
            'running' => 'Em andamento (etapa não registrada)',
            default => 'Etapa não informada',
        };
    }
}
