@extends('admin.layout')
@section('title', 'Editar produto')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">CATÁLOGO / PRODUTO</p><h1>Editar produto</h1><p class="muted">Slugs e identificador legado são imutáveis para preservar integrações e licenças.</p></div>
    <a class="button button-secondary" href="{{ route('admin.products.show', $product) }}">Voltar aos detalhes</a>
</div>
@if($errors->any())<div class="alert-error" role="alert"><strong>Não foi possível salvar.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<article class="card form-card">
    <div class="grid" style="margin-top:0">
        <div><span class="muted">Slug</span><p><code>{{ $product->slug }}</code></p></div>
        <div><span class="muted">Identificador de licença</span><p><code>{{ $product->license_product_slug }}</code></p></div>
    </div>
    <form method="post" action="{{ route('admin.products.update', $product) }}" class="form-grid">
        @csrf @method('PUT')
        <label class="field field-wide">Nome<input name="name" maxlength="190" required value="{{ old('name', $product->name) }}"></label>
        <label class="field">Status<select name="status" required>
            @if($product->licenses_count === 0)<option value="draft" @selected(old('status', $product->status) === 'draft')>Rascunho</option>@endif
            <option value="active" @selected(old('status', $product->status) === 'active')>Ativo</option>
            <option value="archived" @selected(old('status', $product->status) === 'archived')>Arquivado</option>
        </select><small>Arquivar preserva licenças e versões publicadas. Produtos com licenças não podem voltar a rascunho.</small></label>
        <label class="field">Tipo<input value="{{ ucfirst($product->type) }}" disabled><small>O tipo fica fixo depois do cadastro.</small></label>
        <label class="field field-wide">Descrição<textarea name="description" maxlength="5000">{{ old('description', $product->description) }}</textarea></label>
        <label class="field field-wide">Motivo da alteração<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">Salvar alterações</button></div>
    </form>
</article>
@endsection
