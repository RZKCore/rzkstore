@extends('admin.layout')
@section('title', $product->name)
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">CATÁLOGO / PRODUTO</p><h1>{{ $product->name }}</h1><p class="muted">{{ ucfirst($product->type) }} · {{ ['draft' => 'Rascunho', 'active' => 'Ativo', 'archived' => 'Arquivado'][$product->status] ?? $product->status }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="button button-secondary" href="{{ route('admin.products') }}">Voltar</a><a class="button button-secondary" href="{{ route('admin.products.edit', $product) }}">Editar</a>@if($product->status !== 'archived')<a class="button button-primary" href="{{ route('admin.products.releases.create', $product) }}">Publicar versão</a>@endif</div>
</div>
@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif

<div class="grid">
    <article class="card"><span class="muted">Slug</span><p><code>{{ $product->slug }}</code></p></article>
    <article class="card"><span class="muted">Identificador de licença</span><p><code>{{ $product->license_product_slug }}</code></p></article>
    <article class="card"><span class="muted">Versões</span><div class="value">{{ $product->releases->count() }}</div></article>
    <article class="card"><span class="muted">Licenças</span><div class="value">{{ $product->licenses()->count() }}</div></article>
</div>
@if($product->description)<article class="card" style="margin-bottom:22px"><h2>Descrição</h2><p>{{ $product->description }}</p></article>@endif

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>Histórico de versões</h2><p class="muted">Releases publicadas são preservadas e não podem ser substituídas.</p></div></div>
    @forelse($product->releases as $release)
        <section class="card" style="margin-bottom:14px;box-shadow:none">
            <div class="section-heading"><div><h2>{{ $release->version }} <span class="pill">{{ strtoupper($release->channel) }}</span></h2><p class="muted">{{ $release->published_at?->format('d/m/Y H:i') ?? 'Não publicada' }} · {{ $release->package_size ? number_format($release->package_size / 1048576, 2, ',', '.') . ' MB' : 'Tamanho indisponível' }}</p></div></div>
            <p><strong>SHA-256:</strong> <code style="overflow-wrap:anywhere">{{ $release->sha256 ?? '—' }}</code></p>
            @if($release->source_url)<p><strong>Origem:</strong> <a href="{{ $release->source_url }}" target="_blank" rel="noopener noreferrer">{{ $release->source_tag ?: $release->source_url }}</a></p>@endif
            @if($release->requirements)<p><strong>Requisitos:</strong> <code>{{ json_encode($release->requirements, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code></p>@endif
            @if($release->release_notes)<div><strong>Notas da versão</strong><p style="white-space:pre-wrap">{{ $release->release_notes }}</p></div>@endif
        </section>
    @empty
        <p class="empty-state">Nenhuma versão publicada.</p>
    @endforelse
</article>

<article class="card table-card">
    <div class="section-heading"><div><h2>Auditoria do produto</h2><p class="muted">Últimas 50 alterações administrativas.</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>Data</th><th>Administrador</th><th>Ação</th><th>Resultado</th><th>Alterações</th><th>Motivo</th></tr></thead><tbody>
        @forelse($adminEvents as $event)
            <tr><td>{{ $event->created_at?->format('d/m/Y H:i') }}</td><td>{{ $event->user?->name ?? 'Conta removida' }}</td><td>{{ $event->action }}</td><td>{{ $event->outcome }}</td><td>@foreach(($event->metadata['changed_fields'] ?? []) as $field)<div><strong>{{ $field }}</strong>: {{ $event->metadata['before'][$field] ?? '—' }} → {{ $event->metadata['after'][$field] ?? '—' }}</div>@endforeach @if(!count($event->metadata['changed_fields'] ?? []))—@endif</td><td>{{ $event->metadata['reason'] ?? '—' }}</td></tr>
        @empty<tr><td colspan="6" class="empty-state">Nenhuma alteração registrada.</td></tr>@endforelse
    </tbody></table></div>
</article>
@endsection
