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
            <div class="card"><span class="muted">Versão</span><div class="value">{{ $preview['version'] }}</div></div>
            <div class="card"><span class="muted">Canal</span><div class="value">{{ ucfirst($preview['channel']) }}</div></div>
            <div class="card"><span class="muted">Pacote</span><div class="value">{{ number_format($preview['size']/1048576, 2) }} MB</div></div>
        </div>
        <p>SHA-256 <code>{{ $preview['sha256'] }}</code></p>
        <p>Assinatura: <strong>{{ $preview['verified'] ? 'Verificada' : 'Rejeitada' }}</strong></p>
        @if($preview['notes'])<div class="card">{{ $preview['notes'] }}</div>@endif
        <p><button class="button button-secondary" disabled>Instalação bloqueada até validar backup e rollback no DirectAdmin</button></p>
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
            <thead><tr><th>Destino</th><th>De</th><th>Para</th><th>Status</th><th>Data</th></tr></thead>
            <tbody>
                @forelse($updates as $update)
                    <tr>
                        <td>{{ $update->product?->name ?? 'Script RZKStore' }}</td>
                        <td>{{ $update->from_version ?? '—' }}</td>
                        <td>{{ $update->to_version }}</td>
                        <td><span class="pill">{{ $update->status }}</span></td>
                        <td>{{ $update->started_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Nenhuma atualização executada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $updates->links() }}</div>
</article>
@endsection
