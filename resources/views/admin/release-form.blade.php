@extends('admin.layout')

@section('title', 'Publicar versão')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">DISTRIBUIÇÃO / VERSÃO</p>
        <h1>Publicar versão</h1>
        <p class="muted">Produto: <strong>{{ $product->name }}</strong> · {{ $product->slug }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('admin.products') }}">Voltar aos produtos</a>
</div>

<article class="card form-card">
    <div class="section-heading">
        <div>
            <h2>Pacote e notas da versão</h2>
            <p class="muted">O ZIP é armazenado em área privada e recebe verificação SHA-256.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert-error" role="alert">
            <strong>Revise os dados da versão.</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="form-grid" method="post" enctype="multipart/form-data" action="{{ route('admin.products.releases.store', $product) }}">
        @csrf
        <label class="field">
            <span>Versão</span>
            <input name="version" required maxlength="64" value="{{ old('version') }}" placeholder="Ex.: 1.2.0">
        </label>
        <label class="field">
            <span>Canal</span>
            <select name="channel" required>
                <option value="stable" @selected(old('channel', 'stable') === 'stable')>Estável</option>
                <option value="rc" @selected(old('channel') === 'rc')>Release candidate</option>
                <option value="beta" @selected(old('channel') === 'beta')>Beta</option>
                <option value="alpha" @selected(old('channel') === 'alpha')>Alpha</option>
            </select>
        </label>
        <label class="field field-wide">
            <span>Notas da versão <small>Opcional</small></span>
            <textarea name="release_notes" maxlength="20000" rows="5" placeholder="Descreva as mudanças desta versão">{{ old('release_notes') }}</textarea>
        </label>
        <label class="field field-wide">
            <span>Requisitos e compatibilidade <small>JSON opcional</small></span>
            <textarea name="requirements" maxlength="5000" rows="3" placeholder='{"php": ">=8.1", "wordpress": ">=6.2"}'>{{ old('requirements') }}</textarea>
        </label>
        <label class="field">
            <span>Link da release no GitHub <small>Opcional</small></span>
            <input name="source_url" type="url" value="{{ old('source_url') }}" placeholder="https://github.com/.../releases/tag/...">
        </label>
        <label class="field">
            <span>Tag do GitHub <small>Opcional</small></span>
            <input name="source_tag" maxlength="190" value="{{ old('source_tag') }}" placeholder="v1.2.0">
        </label>
        <label class="field field-wide upload-field">
            <span>Pacote ZIP <small>Máximo 100 MB</small></span>
            <input type="file" name="package" accept=".zip,application/zip" required>
        </label>
        <div class="form-actions field-wide">
            <button class="button button-primary" type="submit">Validar e publicar versão</button>
        </div>
    </form>
</article>
@endsection
