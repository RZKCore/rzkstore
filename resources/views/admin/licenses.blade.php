@extends('admin.layout')
@section('title', __('admin.licenses'))
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ strtoupper(__('admin.licensing')) }}</p><h1>{{ __('admin.licenses') }}</h1><p class="muted">{{ __('admin.license_key_once') }}</p></div>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>Revise os campos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($key = session('issued_license_once'))
    <article class="card"><strong>Guarde esta chave agora; ela não será exibida novamente.</strong><p><code>{{ $key['key'] }}</code></p><a class="button button-secondary" href="{{ route('admin.licenses.show', $key['id']) }}">Abrir licença</a></article>
@endif

<article class="card">
    <h2>{{ __('admin.issue_license') }}</h2>
    <form method="post" action="{{ route('admin.licenses.store') }}" class="form-grid" style="margin-top:18px">
        @csrf
        <label class="field">{{ __('admin.product') }}<select name="product_id" required><option value="">{{ __('admin.select') }}</option>@foreach($activeProducts as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></label>
        <label class="field">{{ __('admin.activation_limit') }}<input name="activation_limit" type="number" min="0" max="1000" value="1" required><small>{{ __('admin.unlimited_hint') }}</small></label>
        <label class="field">{{ __('admin.customer_name') }}<input name="customer_name" maxlength="190"></label>
        <label class="field">{{ __('admin.customer_email') }}<input name="customer_email" type="email" maxlength="190"></label>
        <label class="field">{{ __('admin.expiration') }}<input name="expires_at" type="date"></label>
        <div class="form-actions field-wide"><button class="button button-primary">{{ __('admin.generate_key') }}</button></div>
    </form>
</article>

<article class="card table-card" style="margin-top:22px">
    <div class="section-heading"><div><h2>{{ __('admin.registered_licenses') }}</h2><p class="muted">{{ __('admin.search_license_hint') }}</p></div></div>
    <form method="get" action="{{ route('admin.licenses') }}" class="form-grid" style="margin-bottom:20px">
        <label class="field">{{ __('admin.search') }}<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('admin.prefix_name_email_domain') }}"></label>
        <label class="field">Produto<select name="product_id"><option value="">Todos</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected((string)($filters['product_id'] ?? '') === (string)$product->id)>{{ $product->name }}</option>@endforeach</select></label>
        <label class="field">Status<select name="status"><option value="">Todos</option>@foreach(['active' => 'Ativa', 'suspended' => 'Suspensa', 'revoked' => 'Revogada'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <div class="form-actions" style="align-items:end;justify-content:flex-start;gap:8px"><button class="button button-primary">Filtrar</button><a class="button button-secondary" href="{{ route('admin.licenses') }}">Limpar</a></div>
    </form>
    <div class="table-scroll"><table><thead><tr><th>{{ __('admin.prefix') }}</th><th>{{ __('admin.customer') }}</th><th>{{ __('admin.product') }}</th><th>{{ __('admin.status') }}</th><th>{{ __('admin.activations') }}</th><th>{{ __('admin.expiration_date') }}</th><th>{{ __('admin.license_details') }}</th></tr></thead><tbody>
        @forelse($licenses as $license)
            <tr><td>{{ $license->key_prefix }}…</td><td>{{ $license->customer_name ?? '—' }}<br><small class="muted">{{ $license->customer_email }}</small></td><td>{{ $license->product->name }}</td><td><span class="status-pill">{{ ['active' => __('admin.active_feminine'), 'suspended' => __('admin.suspended'), 'revoked' => __('admin.revoked')][$license->status] ?? $license->status }}</span></td><td>{{ $license->activations_count }} / {{ $license->activation_limit === 0 ? __('admin.unlimited') : $license->activation_limit }}</td><td>{{ $license->expires_at?->format(app()->getLocale() === 'en' ? 'm/d/Y' : 'd/m/Y') ?? __('admin.indefinite') }}</td><td><a class="button button-secondary button-small" href="{{ route('admin.licenses.show', $license) }}">{{ __('admin.open_license') }}</a></td></tr>
        @empty<tr><td colspan="7" class="empty-state">{{ __('admin.no_licenses') }}</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $licenses->links() }}</div>
</article>
@endsection
