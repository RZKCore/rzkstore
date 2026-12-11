@extends('admin.layout')
@section('title', $product->name)
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ __('admin.catalog') }} / {{ __('admin.product') }}</p><h1>{{ $product->name }}</h1><p class="muted">{{ __('admin.'.$product->type) }} · {{ __('admin.'.$product->status) }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="button button-secondary" href="{{ route('admin.products') }}">{{ __('admin.back') }}</a><a class="button button-secondary" href="{{ route('admin.products.edit', $product) }}">{{ __('admin.edit') }}</a>@if($product->status !== 'archived')<a class="button button-primary" href="{{ route('admin.products.releases.create', $product) }}">{{ __('admin.publish_version') }}</a>@endif</div>
</div>
@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif

<div class="grid">
    <article class="card"><span class="muted">Slug</span><p><code>{{ $product->slug }}</code></p></article>
    <article class="card"><span class="muted">{{ __('admin.license_identifier') }}</span><p><code>{{ $product->license_product_slug }}</code></p></article>
    <article class="card"><span class="muted">{{ __('admin.versions') }}</span><div class="value">{{ $product->releases->count() }}</div></article>
    <article class="card"><span class="muted">{{ __('admin.licenses') }}</span><div class="value">{{ $product->licenses()->count() }}</div></article>
</div>
@if($product->description)<article class="card" style="margin-bottom:22px"><h2>{{ __('admin.description') }}</h2><p>{{ $product->description }}</p></article>@endif

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>{{ __('admin.version_history') }}</h2><p class="muted">{{ __('admin.releases_immutable') }}</p></div></div>
    @forelse($product->releases as $release)
        <section class="card" style="margin-bottom:14px;box-shadow:none">
            <div class="section-heading"><div><h2>{{ $release->version }} <span class="pill">{{ strtoupper($release->channel) }}</span></h2><p class="muted">{{ $release->published_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') ?? __('admin.unpublished') }} · {{ $release->package_size ? number_format($release->package_size / 1048576, 2, app()->getLocale() === 'en' ? '.' : ',', app()->getLocale() === 'en' ? ',' : '.') . ' MB' : __('admin.size_unavailable') }}</p></div></div>
            <p><strong>SHA-256:</strong> <code style="overflow-wrap:anywhere">{{ $release->sha256 ?? '—' }}</code></p>
            @if($release->source_url)<p><strong>{{ __('admin.source') }}:</strong> <a href="{{ $release->source_url }}" target="_blank" rel="noopener noreferrer">{{ $release->source_tag ?: $release->source_url }}</a></p>@endif
            @if($release->requirements)<p><strong>{{ __('admin.requirements') }}:</strong> <code>{{ json_encode($release->requirements, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code></p>@endif
            @if($release->release_notes)<div><strong>{{ __('admin.version_notes') }}</strong><p style="white-space:pre-wrap">{{ $release->release_notes }}</p></div>@endif
        </section>
    @empty
        <p class="empty-state">{{ __('admin.no_published_releases') }}</p>
    @endforelse
</article>

<article class="card table-card">
    <div class="section-heading"><div><h2>{{ __('admin.product_audit') }}</h2><p class="muted">{{ __('admin.last_50_product_changes') }}</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>{{ __('admin.date') }}</th><th>{{ __('admin.administrator') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.result') }}</th><th>{{ __('admin.changes') }}</th><th>{{ __('admin.reason') }}</th></tr></thead><tbody>
        @forelse($adminEvents as $event)
            <tr><td>{{ $event->created_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') }}</td><td>{{ $event->user?->name ?? __('admin.removed_account') }}</td><td>{{ $event->action }}</td><td>{{ $event->outcome }}</td><td>@foreach(($event->metadata['changed_fields'] ?? []) as $field)<div><strong>{{ __('admin.'.$field) }}</strong>: {{ $event->metadata['before'][$field] ?? '—' }} → {{ $event->metadata['after'][$field] ?? '—' }}</div>@endforeach @if(!count($event->metadata['changed_fields'] ?? []))—@endif</td><td>{{ $event->metadata['reason'] ?? '—' }}</td></tr>
        @empty<tr><td colspan="6" class="empty-state">{{ __('admin.no_product_changes') }}</td></tr>@endforelse
    </tbody></table></div>
</article>
@endsection
