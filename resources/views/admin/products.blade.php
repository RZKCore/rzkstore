@extends('admin.layout')

@section('title', 'Produtos')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">CATÁLOGO</p>
        <h1>Produtos</h1>
        <p class="muted">Gerencie temas, plugins, scripts e suas versões distribuídas.</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="button button-primary">＋ Cadastrar produto</a>
</div>

@if(session('status'))
    <div class="alert-success" role="status">{{ session('status') }}</div>
@endif

<article class="card table-card">
    <div class="section-heading">
        <div>
            <h2>Catálogo de produtos</h2>
            <p class="muted">{{ $products->total() }} produto(s) cadastrado(s).</p>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Produto</th><th>Tipo</th><th>Status</th><th>Versões</th><th>Licenças</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td><strong>{{ $product->name }}</strong><br><small class="muted">{{ $product->slug }}</small></td>
                        <td>{{ ucfirst($product->type) }}</td>
                        <td><span class="status-pill status-{{ $product->status }}">{{ ucfirst($product->status) }}</span></td>
                        <td>{{ $product->releases_count }}
                            @if($product->releases->isNotEmpty())
                                <details style="margin-top:8px"><summary class="muted">Ver histórico</summary>
                                    <ul style="margin:8px 0 0;padding-left:18px">
                                        @foreach($product->releases->sort(fn ($a, $b) => version_compare($b->version, $a->version)) as $release)
                                            <li><strong>{{ $release->version }}</strong> · {{ strtoupper($release->channel) }} · {{ $release->published_at?->format('d/m/Y H:i') ?? 'não publicada' }}@if($release->sha256) · SHA-256 {{ substr($release->sha256, 0, 12) }}…@endif</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td>{{ $product->licenses_count }}</td>
                        <td><a class="button button-secondary button-small" href="{{ route('admin.products.releases.create', $product) }}">Publicar versão</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Nenhum produto cadastrado. Crie o primeiro produto para começar a publicar versões.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $products->links() }}</div>
</article>
@endsection
