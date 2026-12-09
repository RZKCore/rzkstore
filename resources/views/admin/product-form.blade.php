@extends('admin.layout')

@section('title', 'Cadastrar produto')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">CATÁLOGO / NOVO PRODUTO</p>
        <h1>Cadastrar produto</h1>
        <p class="muted">Cadastre um tema, plugin ou script para gerenciar versões e licenças.</p>
    </div>
    <a class="button button-secondary" href="{{ route('admin.products') }}">Voltar aos produtos</a>
</div>

<article class="card form-card">
    <div class="section-heading">
        <div>
            <h2>Informações do produto</h2>
            <p class="muted">O identificador é usado nas integrações e na API de licenças.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert-error" role="alert">
            <strong>Revise os campos abaixo.</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="form-grid" method="post" action="{{ route('admin.products.store') }}">
        @csrf
        <label class="field">
            <span>Nome do produto</span>
            <input name="name" required maxlength="190" value="{{ old('name') }}" placeholder="Ex.: Dooplay Prime">
        </label>
        <label class="field">
            <span>Slug</span>
            <input name="slug" maxlength="100" value="{{ old('slug') }}" placeholder="Gerado automaticamente se ficar vazio">
        </label>
        <label class="field">
            <span>Tipo</span>
            <select name="type" required>
                <option value="theme" @selected(old('type', 'theme') === 'theme')>Tema</option>
                <option value="plugin" @selected(old('type') === 'plugin')>Plugin</option>
                <option value="script" @selected(old('type') === 'script')>Script</option>
                <option value="other" @selected(old('type') === 'other')>Outro</option>
            </select>
        </label>
        <label class="field">
            <span>Identificador legado da licença</span>
            <input name="license_product_slug" maxlength="100" value="{{ old('license_product_slug') }}" placeholder="Igual ao slug se ficar vazio">
        </label>
        <label class="field">
            <span>Status inicial</span>
            <select name="status" required>
                <option value="draft" @selected(old('status', 'draft') === 'draft')>Rascunho</option>
                <option value="active" @selected(old('status') === 'active')>Ativo</option>
                <option value="archived" @selected(old('status') === 'archived')>Arquivado</option>
            </select>
        </label>
        <label class="field field-wide">
            <span>Descrição <small>Opcional</small></span>
            <textarea name="description" maxlength="5000" rows="4" placeholder="Resumo do produto e da sua finalidade">{{ old('description') }}</textarea>
        </label>
        <div class="form-actions field-wide">
            <button class="button button-primary" type="submit">Salvar produto</button>
        </div>
    </form>
</article>
@endsection
