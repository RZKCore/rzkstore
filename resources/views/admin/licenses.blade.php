@extends('admin.layout')
@section('title', 'Licenças')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">LICENCIAMENTO</p><h1>Licenças</h1><p class="muted">A chave completa aparece somente uma vez após a emissão.</p></div>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>Revise os campos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($key = session('issued_license_once'))
    <article class="card"><strong>Guarde esta chave agora; ela não será exibida novamente.</strong><p><code>{{ $key['key'] }}</code></p><a class="button button-secondary" href="{{ route('admin.licenses.show', $key['id']) }}">Abrir licença</a></article>
@endif

<article class="card">
    <h2>Emitir licença</h2>
    <form method="post" action="{{ route('admin.licenses.store') }}" class="form-grid" style="margin-top:18px">
        @csrf
        <label class="field">Produto<select name="product_id" required><option value="">Selecione</option>@foreach($activeProducts as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></label>
        <label class="field">Limite de ativações<input name="activation_limit" type="number" min="0" max="1000" value="1" required><small>Use 0 para ativações ilimitadas.</small></label>
        <label class="field">Nome do cliente<input name="customer_name" maxlength="190"></label>
        <label class="field">E-mail do cliente<input name="customer_email" type="email" maxlength="190"></label>
        <label class="field">Validade<input name="expires_at" type="date"></label>
        <div class="form-actions field-wide"><button class="button button-primary">Gerar chave</button></div>
    </form>
</article>

<article class="card table-card" style="margin-top:22px">
    <div class="section-heading"><div><h2>Licenças cadastradas</h2><p class="muted">Pesquise por prefixo, cliente, e-mail ou domínio.</p></div></div>
    <form method="get" action="{{ route('admin.licenses') }}" class="form-grid" style="margin-bottom:20px">
        <label class="field">Busca<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Prefixo, nome, e-mail ou domínio"></label>
        <label class="field">Produto<select name="product_id"><option value="">Todos</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected((string)($filters['product_id'] ?? '') === (string)$product->id)>{{ $product->name }}</option>@endforeach</select></label>
        <label class="field">Status<select name="status"><option value="">Todos</option>@foreach(['active' => 'Ativa', 'suspended' => 'Suspensa', 'revoked' => 'Revogada'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <div class="form-actions" style="align-items:end;justify-content:flex-start;gap:8px"><button class="button button-primary">Filtrar</button><a class="button button-secondary" href="{{ route('admin.licenses') }}">Limpar</a></div>
    </form>
    <div class="table-scroll"><table><thead><tr><th>Prefixo</th><th>Cliente</th><th>Produto</th><th>Status</th><th>Ativações</th><th>Validade</th><th>Detalhes</th></tr></thead><tbody>
        @forelse($licenses as $license)
            <tr><td>{{ $license->key_prefix }}…</td><td>{{ $license->customer_name ?? '—' }}<br><small class="muted">{{ $license->customer_email }}</small></td><td>{{ $license->product->name }}</td><td><span class="status-pill">{{ ['active' => 'Ativa', 'suspended' => 'Suspensa', 'revoked' => 'Revogada'][$license->status] ?? $license->status }}</span></td><td>{{ $license->activations_count }} / {{ $license->activation_limit === 0 ? 'Ilimitado' : $license->activation_limit }}</td><td>{{ $license->expires_at?->format('d/m/Y') ?? 'Vitalícia' }}</td><td><a class="button button-secondary button-small" href="{{ route('admin.licenses.show', $license) }}">Abrir licença</a></td></tr>
        @empty<tr><td colspan="7" class="empty-state">Nenhuma licença encontrada.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $licenses->links() }}</div>
</article>
@endsection
