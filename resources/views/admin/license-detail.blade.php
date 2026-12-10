@extends('admin.layout')
@section('title', 'Licença ' . $license->key_prefix)
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">LICENCIAMENTO / DETALHES</p><h1>{{ $license->key_prefix }}…</h1><p class="muted">{{ $license->product->name }} · a chave completa não pode ser recuperada.</p></div>
    <a class="button button-secondary" href="{{ route('admin.licenses') }}">Voltar às licenças</a>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>Revise os campos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="grid">
    <article class="card"><span class="muted">Status</span><div class="value" style="font-size:22px">{{ ['active' => 'Ativa', 'suspended' => 'Suspensa', 'revoked' => 'Revogada'][$license->status] ?? $license->status }}</div></article>
    <article class="card"><span class="muted">Ativações</span><div class="value">{{ $license->activations->count() }} / {{ $license->activation_limit === 0 ? 'Ilimitado' : $license->activation_limit }}</div></article>
    <article class="card"><span class="muted">Validade</span><div class="value" style="font-size:22px">{{ $license->expires_at?->format('d/m/Y') ?? 'Vitalícia' }}</div></article>
</div>

<article class="card" style="margin-bottom:22px">
    <h2>Dados da licença</h2>
    <form method="post" action="{{ route('admin.licenses.update', $license) }}" class="form-grid" style="margin-top:18px">
        @csrf
        <label class="field">Nome do cliente<input name="customer_name" maxlength="190" value="{{ old('customer_name', $license->customer_name) }}"></label>
        <label class="field">E-mail do cliente<input name="customer_email" type="email" maxlength="190" value="{{ old('customer_email', $license->customer_email) }}"></label>
        <label class="field">Limite de ativações<input name="activation_limit" type="number" min="0" max="1000" required value="{{ old('activation_limit', $license->activation_limit) }}"><small>Use 0 para ativações ilimitadas. Para reduzir o limite, libere domínios até o total ficar dentro dele.</small></label>
        <label class="field">Validade<input name="expires_at" type="date" value="{{ old('expires_at', $license->expires_at?->format('Y-m-d')) }}"><small>Deixe vazio para validade vitalícia.</small></label>
        <label class="field field-wide">Motivo da alteração<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">Salvar dados</button></div>
    </form>
</article>

<article class="card" style="margin-bottom:22px">
    <h2>Alterar status</h2>
    <p class="muted">Suspender ou revogar bloqueia a validação, mas preserva os domínios cadastrados para revisão ou reativação.</p>
    <form method="post" action="{{ route('admin.licenses.status', $license) }}" class="form-grid">
        @csrf
        <label class="field">Novo status<select name="status" required>@foreach(($license->status === 'revoked' ? ['revoked' => 'Revogada'] : ['active' => 'Ativa', 'suspended' => 'Suspensa', 'revoked' => 'Revogada']) as $value => $label)<option value="{{ $value }}" @selected(old('status', $license->status) === $value)>{{ $label }}</option>@endforeach</select>@if($license->status === 'revoked')<small>Revogação é definitiva; emita uma nova licença para restaurar o acesso.</small>@endif</label>
        <label class="field">Motivo<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">Atualizar status</button></div>
    </form>
</article>

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>Domínios ativados</h2><p class="muted">Libere apenas a instalação selecionada. A mudança é registrada na auditoria.</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>Domínio</th><th>Ambiente</th><th>Ativado em</th><th>Última validação</th><th>Ação</th></tr></thead><tbody>
        @forelse($license->activations as $activation)
            <tr><td>{{ $activation->site_host }}</td><td>{{ $activation->environment }}</td><td>{{ $activation->activated_at?->format('d/m/Y H:i') ?? '—' }}</td><td>{{ $activation->last_checked_at?->format('d/m/Y H:i') ?? '—' }}</td><td><form method="post" action="{{ route('admin.licenses.activations.release', [$license, $activation->id]) }}">@csrf<label class="field">Motivo<input name="reason" minlength="8" maxlength="500" required placeholder="Ex.: cliente mudou de domínio"></label><button class="button button-secondary button-small" style="margin-top:7px">Liberar domínio</button></form></td></tr>
        @empty<tr><td colspan="5" class="empty-state">Nenhum domínio ativado.</td></tr>@endforelse
    </tbody></table></div>
</article>

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>Auditoria administrativa</h2><p class="muted">Últimas 50 ações feitas nesta licença.</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>Data</th><th>Administrador</th><th>Ação</th><th>Resultado</th><th>Campos alterados</th><th>Motivo</th></tr></thead><tbody>
        @forelse($adminEvents as $event)
            <tr><td>{{ $event->created_at?->format('d/m/Y H:i') }}</td><td>{{ $event->user?->name ?? 'Conta removida' }}</td><td>{{ $event->action }}</td><td>{{ $event->outcome }}</td><td>@foreach(($event->metadata['changed_fields'] ?? []) as $field)<div><strong>{{ $field }}</strong>: {{ $event->metadata['before'][$field] ?? '—' }} → {{ $event->metadata['after'][$field] ?? '—' }}</div>@endforeach @if(isset($event->metadata['activation_id']))<div>Domínio liberado: {{ $event->metadata['site_host'] ?? 'não disponível' }} (ativação #{{ $event->metadata['activation_id'] }})</div>@elseif(!count($event->metadata['changed_fields'] ?? []))—@endif</td><td>{{ $event->metadata['reason'] ?? '—' }}</td></tr>
        @empty<tr><td colspan="6" class="empty-state">Nenhuma ação administrativa registrada.</td></tr>@endforelse
    </tbody></table></div>
</article>

<article class="card table-card">
    <div class="section-heading"><div><h2>Eventos de validação</h2><p class="muted">Eventos recentes registrados pela integração.</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>Data</th><th>Ação</th><th>Domínio</th><th>Resultado</th></tr></thead><tbody>
        @forelse($licenseEvents as $event)
            <tr><td>{{ $event->created_at?->format('d/m/Y H:i') }}</td><td>{{ $event->action }}</td><td>{{ $event->site_host ?? '—' }}</td><td>{{ $event->result }}</td></tr>
        @empty<tr><td colspan="4" class="empty-state">Nenhum evento de integração registrado.</td></tr>@endforelse
    </tbody></table></div>
</article>
@endsection
