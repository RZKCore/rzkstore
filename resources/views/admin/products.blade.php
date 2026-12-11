@extends('admin.layout')

@section('title', __('admin.products'))

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ strtoupper(__('admin.catalog')) }}</p><h1>{{ __('admin.products') }}</h1><p class="muted">{{ __('admin.manage_products') }}</p></div>
    <a href="{{ route('admin.products.create') }}" class="button button-primary">{{ __('admin.register_product') }}</a>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>Revise os filtros.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<article class="card table-card">
    <div class="section-heading"><div><h2>{{ __('admin.product_catalog') }}</h2><p class="muted">{{ __('admin.products_count', ['count' => $products->total()]) }}</p></div></div>
    <form method="get" action="{{ route('admin.products') }}" class="form-grid" style="margin-bottom:20px">
        <label class="field">{{ __('admin.search') }}<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('admin.name_or_identifier') }}"></label>
        <label class="field">{{ __('admin.type') }}<select name="type"><option value="">{{ __('admin.all') }}</option>@foreach(['theme' => __('admin.theme'), 'plugin' => __('admin.plugin'), 'script' => __('admin.script'), 'other' => __('admin.other')] as $value => $label)<option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="field">{{ __('admin.status') }}<select name="status"><option value="">{{ __('admin.all') }}</option>@foreach(['draft' => __('admin.draft'), 'active' => __('admin.active'), 'archived' => __('admin.archived')] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="field">{{ __('admin.release_channel') }}<select name="channel"><option value="">{{ __('admin.all') }}</option>@foreach(['stable' => __('admin.stable'), 'rc' => 'RC', 'beta' => 'Beta', 'alpha' => 'Alpha'] as $value => $label)<option value="{{ $value }}" @selected(($filters['channel'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <div class="form-actions field-wide" style="justify-content:flex-start;gap:8px"><button class="button button-primary">{{ __('admin.filter') }}</button><a href="{{ route('admin.products') }}" class="button button-secondary">{{ __('admin.clear') }}</a></div>
    </form>
    <div class="table-scroll"><table>
        <thead><tr><th>{{ __('admin.product') }}</th><th>{{ __('admin.type') }}</th><th>{{ __('admin.status') }}</th><th>{{ __('admin.versions') }}</th><th>{{ __('admin.licenses') }}</th><th>{{ __('admin.actions') }}</th></tr></thead>
        <tbody>
            @forelse($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><br><small class="muted">{{ $product->slug }}</small></td>
                    <td>{{ ['theme' => __('admin.theme'), 'plugin' => __('admin.plugin'), 'script' => __('admin.script'), 'other' => __('admin.other')][$product->type] ?? ucfirst($product->type) }}</td>
                    <td><span class="status-pill status-{{ $product->status }}">{{ ['draft' => __('admin.draft'), 'active' => __('admin.active'), 'archived' => __('admin.archived')][$product->status] ?? $product->status }}</span></td>
                    <td>{{ $product->releases_count }}</td>
                    <td>{{ $product->licenses_count }}</td>
                    <td style="white-space:nowrap"><a class="button button-secondary button-small" href="{{ route('admin.products.show', $product) }}">{{ __('admin.details') }}</a> <a class="button button-secondary button-small" href="{{ route('admin.products.edit', $product) }}">{{ __('admin.edit') }}</a> @if($product->status !== 'archived')<a class="button button-secondary button-small" href="{{ route('admin.products.releases.create', $product) }}">{{ __('admin.publish_version') }}</a>@endif</td>
                </tr>
            @empty<tr><td colspan="6" class="empty-state">{{ __('admin.no_products') }}</td></tr>@endforelse
        </tbody>
    </table></div>
    <div class="pagination">{{ $products->links() }}</div>
</article>
@endsection
