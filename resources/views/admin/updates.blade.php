@extends('admin.layout')

@section('title', 'Atualizações')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">MANUTENÇÃO</p>
        <h1>Atualizações</h1>
        <p class="muted">Verifique Releases oficiais do GitHub e valide pacote, checksum e assinatura antes de atualizar.</p>
    </div>
</div>

@if(session('status'))
    <div class="alert-success" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert-error" role="alert">{{ $errors->first() }}</div>
@endif

<article class="card form-card preflight-card">
    <div class="section-heading">
        <div>
            <h2>Pré-verificação da hospedagem</h2>
            <p class="muted">Conferimos os requisitos do servidor antes de colocar uma atualização na fila.</p>
        </div>
        @if($preflightFailures)
            <span class="preflight-badge preflight-fail">{{ count($preflightFailures) }} bloqueio(s)</span>
        @else
            <span class="preflight-badge preflight-pass">Pronto para atualizar</span>
        @endif
    </div>
    <ul class="preflight-list">
        @foreach($preflightChecks as $check)
            <li>
                <span class="preflight-badge preflight-{{ $check['status'] }}">{{ $check['status'] === 'pass' ? 'OK' : ($check['status'] === 'warning' ? 'Atenção' : 'Falha') }}</span>
                <div><strong>{{ $check['name'] }}</strong><p class="muted">{{ $check['details'] }}</p></div>
            </li>
        @endforeach
    </ul>
    <p class="muted">Backup de arquivos e banco e teste de restauração precisam ser confirmados manualmente; a hospedagem não consegue validar isso sozinha.</p>
</article>

<article class="card form-card">
    <div class="section-heading">
        <div>
            <h2>Release oficial do servidor</h2>
            <p class="muted">Repositório conectado: <strong>{{ $repository }}</strong> · Canal: <strong>{{ strtoupper($channel) }}</strong></p>
        </div>
        <div class="actions">
            <span class="status-pill">GitHub Releases</span>
            <a class="button button-secondary" href="{{ route('admin.updates', ['refresh' => 1]) }}">Verificar agora</a>
        </div>
    </div>

    <p class="muted">Para repositórios públicos, não é necessário token. Repositórios privados precisam de token GitHub somente leitura. A chave pública de assinatura deve estar configurada no <code>.env</code> da hospedagem.</p>

    @if($previewError)
        <div class="alert-error" role="alert">{{ $previewError }}</div>
    @endif

    @if($preview)
        <div class="grid">
            <div class="card"><span class="muted">Versão instalada</span><div class="value">{{ $installedVersion }}</div></div>
            <div class="card"><span class="muted">Versão</span><div class="value">{{ $preview['version'] }}</div></div>
            <div class="card"><span class="muted">Canal</span><div class="value">{{ ucfirst($preview['channel']) }}</div></div>
            <div class="card"><span class="muted">Pacote</span><div class="value">{{ number_format($preview['size']/1048576, 2) }} MB</div></div>
        </div>
        <p>SHA-256 <code>{{ $preview['sha256'] }}</code></p>
        <p>Assinatura: <strong>{{ $preview['verified'] ? 'Verificada' : 'Rejeitada' }}</strong></p>
        @if($preview['notes'])<div class="card">{{ $preview['notes'] }}</div>@endif
        @if($updateAvailable)
            @if($preflightFailures)
                <div class="alert-error" role="alert">Resolva os bloqueios da pré-verificação antes de enfileirar a atualização.</div>
            @elseif($updaterEnabled)
                <form method="post" action="{{ route('admin.updates.install') }}" style="margin-top:20px">
                    @csrf
                    <label class="field" style="display:flex;flex-direction:row;align-items:flex-start;margin-bottom:14px">
                        <input type="checkbox" name="backup_confirmed" value="1" required style="width:auto;min-height:auto;margin-top:4px">
                        <span>Confirmei que existe um backup recente dos arquivos e do banco e que a restauração foi validada.</span>
                    </label>
                    <button class="button button-primary" type="submit">Colocar atualização na fila</button>
                </form>
                <p class="muted">A instalação roda em segundo plano fora do limite de tempo do navegador. O site só entra em manutenção durante a troca dos arquivos. Configure no DirectAdmin uma tarefa cron a cada minuto para executar <code>cd {{ base_path() }} &amp;&amp; php artisan rzkstore:update:worker</code>. Esse worker direto também funciona em hospedagens que desativam <code>proc_open</code>. Acompanhe o resultado no histórico abaixo.</p>
            @else
                <p><button class="button button-secondary" disabled>Instalação desativada pela configuração da hospedagem</button></p>
                <p class="muted">Ative <code>RZKSTORE_UPDATER_ENABLED=true</code> no <code>.env</code> depois de confirmar os backups e limpar o cache de configuração.</p>
            @endif
        @else
            <p class="muted">O servidor já está nesta versão ou em uma mais recente.</p>
        @endif

        <form method="post" action="{{ route('admin.updates.simulate') }}" style="margin-top:18px">
            @csrf
            <button class="button button-secondary" type="submit">Simular validação completa sem instalar</button>
        </form>
        <p class="muted">A simulação baixa o ZIP, confirma assinatura, checksum, estrutura e espaço em disco em segundo plano; não substitui arquivos, não executa migrações e não ativa manutenção.</p>
    @else
        <p class="muted">Nenhum pacote validado disponível.</p>
    @endif
</article>

<article class="card table-card">
    <div class="section-heading">
        <div>
            <h2>Histórico</h2>
            <p class="muted">Atualizações registradas nesta instalação.</p>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>ID</th><th>Destino</th><th>De</th><th>Para</th><th>Status</th><th>Etapa</th><th>Data</th></tr></thead>
            <tbody>
                @forelse($updates as $update)
                    <tr>
                        <td>#{{ $update->id }}</td>
                        <td>{{ $update->target_type === 'simulation' ? 'Simulação de atualização' : ($update->product?->name ?? 'Script RZKStore') }}</td>
                        <td>{{ $update->from_version ?? '—' }}</td>
                        <td>{{ $update->to_version ?? 'Aguardando release' }}</td>
                        <td><span class="pill">{{ $update->status }}</span></td>
                        <td>
                            {{ $update->stage_label }}
                            @if(in_array($update->status, ['failed', 'rollback_failed'], true) && $update->failure_summary)
                                <details class="update-error"><summary>Ver diagnóstico</summary><p>{{ $update->failure_summary }}</p></details>
                            @endif
                        </td>
                        <td>{{ $update->started_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Nenhuma atualização executada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $updates->links() }}</div>
</article>
@endsection
