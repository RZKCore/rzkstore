@extends('admin.layout')

@section('title', __('admin.publish_release'))

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ __('admin.distribution_version') }}</p>
        <h1>{{ __('admin.publish_release') }}</h1>
        <p class="muted">{{ __('admin.product') }}: <strong>{{ $product->name }}</strong> · {{ $product->slug }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('admin.products') }}">{{ __('admin.back_to_products') }}</a>
</div>

<article class="card form-card">
    <div class="section-heading">
        <div>
            <h2>{{ __('admin.package_release_notes') }}</h2>
            <p class="muted">{{ __('admin.private_zip_help') }}</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert-error" role="alert">
            <strong>{{ __('admin.review_release_fields') }}</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="form-grid" method="post" enctype="multipart/form-data" action="{{ route('admin.products.releases.store', $product) }}">
        @csrf
        <label class="field">
            <span>{{ __('admin.version') }}</span>
            <input name="version" required maxlength="64" value="{{ old('version') }}" placeholder="Ex.: 1.2.0">
        </label>
        <label class="field">
            <span>{{ __('admin.channel') }}</span>
            <select name="channel" required>
                <option value="stable" @selected(old('channel', 'stable') === 'stable')>{{ __('admin.stable') }}</option>
                <option value="rc" @selected(old('channel') === 'rc')>Release candidate</option>
                <option value="beta" @selected(old('channel') === 'beta')>Beta</option>
                <option value="alpha" @selected(old('channel') === 'alpha')>Alpha</option>
            </select>
        </label>
        <label class="field field-wide">
            <span>{{ __('admin.version_notes') }} <small>{{ __('admin.optional') }}</small></span>
            <textarea name="release_notes" maxlength="20000" rows="5" placeholder="Descreva as mudanças desta versão">{{ old('release_notes') }}</textarea>
        </label>
        <label class="field field-wide">
            <span>{{ __('admin.compatibility_requirements') }} <small>{{ __('admin.json_optional') }}</small></span>
            <textarea name="requirements" maxlength="5000" rows="3" placeholder='{"php": ">=8.1", "wordpress": ">=6.2"}'>{{ old('requirements') }}</textarea>
        </label>
        <label class="field">
            <span>{{ __('admin.github_release_link') }} <small>{{ __('admin.optional') }}</small></span>
            <input name="source_url" type="url" value="{{ old('source_url') }}" placeholder="https://github.com/.../releases/tag/...">
        </label>
        <label class="field">
            <span>{{ __('admin.github_tag') }} <small>{{ __('admin.optional') }}</small></span>
            <input name="source_tag" maxlength="190" value="{{ old('source_tag') }}" placeholder="v1.2.0">
        </label>
        <label class="field field-wide upload-field">
            <span>{{ __('admin.zip_package') }} <small>{{ __('admin.maximum_100_mb') }}</small></span>
            <input type="file" name="package" accept=".zip,application/zip" required>
        </label>
        <div class="form-actions field-wide">
            <button class="button button-primary" type="submit">{{ __('admin.validate_publish') }}</button>
        </div>
    </form>
</article>
@endsection
