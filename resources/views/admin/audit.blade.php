@extends('admin.layout')

@section('title', 'Auditoria administrativa')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">SEGURANÇA E OPERAÇÃO</p>
        <h1>Auditoria administrativa</h1>
        <p class="muted">Histórico de alterações, tentativas e resultados no painel.</p>
    </div>
</div>

<article class="card table-card">
    <div class="section-heading">
        <div>
            <h2>Ações recentes</h2>
            <p class="muted">Chaves de licença, senhas e conteúdo dos pacotes não são registrados.</p>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Data</th><th>Administrador</th><th>Ação</th><th>Alvo</th><th>Resultado</th><th>HTTP</th></tr></thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td>{{ $event->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $event->user?->name ?? 'Conta removida' }}</td>
                        <td><code>{{ $event->action }}</code></td>
                        <td>{{ $event->subject_type ? $event->subject_type . ' #' . $event->subject_id : '—' }}</td>
                        <td><span class="pill">{{ $event->outcome }}</span></td>
                        <td>{{ $event->http_status ?? 'em andamento' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Nenhuma ação administrativa registrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $events->links() }}</div>
</article>
@endsection
