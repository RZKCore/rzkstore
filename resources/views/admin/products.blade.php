@extends('admin.layout')

@section('title', 'Produtos')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">CATÁLOGO</p><h1>Produtos</h1><p class="muted">Gerencie produtos e consulte o histórico imutável das versões.</p></div>
    <a href="{{ route('admin.products.create') }}" class="button button-primary">＋ Cadastrar produto</a>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>Revise os filtros.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<article class="card table-card">
    <div class="section-heading"><div><h2>Catálogo de produtos</h2><p class="muted">{{ $products->total() }} produto(s).</p></div></div>
    <form method="get" action="{{ route('admin.products') }}" class="form-grid" style="margin-bottom:20px">
        <label class="field">Busca<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nome ou identificador"></label>
        <label class="field">Tipo<select name="type"><option value="">Todos</option>@foreach(['theme' => 'Tema', 'plugin' => 'Plugin', 'script' => 'Script', 'other' => 'Outro'] as $value => $label)<option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="field">Status<select name="status"><option value="">Todos</option>@foreach(['draft' => 'Rascunho', 'active' => 'Ativo', 'archived' => 'Arquivado'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="field">Canal de versão<select name="channel"><option value="">Todos</option>@foreach(['stable' => 'Stable', 'rc' => 'RC', 'beta' => 'Beta', 'alpha' => 'Alpha'] as $value => $label)<option value="{{ $value }}" @selected(($filters['channel'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <div class="form-actions field-wide" style="justify-content:flex-start;gap:8px"><button class="button button-primary">Filtrar</button><a href="{{ route('admin.products') }}" class="button button-secondary">Limpar</a></div>
    </form>
    <div class="table-scroll"><table>
        <thead><tr><th>Produto</th><th>Tipo</th><th>Status</th><th>Versões</th><th>Licenças</th><th>Ações</th></tr></thead>
        <tbody>
            @forelse($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><br><small class="muted">{{ $product->slug }}</small></td>
                    <td>{{ ucfirst($product->type) }}</td>
                    <td><span class="status-pill status-{{ $product->status }}">{{ ['draft' => 'Rascunho', 'active' => 'Ativo', 'archived' => 'Arquivado'][$product->status] ?? $product->status }}</span></td>
                    <td>{{ $product->releases_count }}</td>
                    <td>{{ $product->licenses_count }}</td>
                    <td style="white-space:nowrap"><a class="button button-secondary button-small" href="{{ route('admin.products.show', $product) }}">Detalhes</a> <a class="button button-secondary button-small" href="{{ route('admin.products.edit', $product) }}">Editar</a> @if($product->status !== 'archived')<a class="button button-secondary button-small" href="{{ route('admin.products.releases.create', $product) }}">Publicar versão</a>@endif</td>
                </tr>
            @empty<tr><td colspan="6" class="empty-state">Nenhum produto encontrado.</td></tr>@endforelse
        </tbody>
    </table></div>
    <div class="pagination">{{ $products->links() }}</div>
</article>
@endsection
