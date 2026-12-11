@extends('admin.layout')
@section('title', __('admin.edit_product'))
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ __('admin.catalog') }} / {{ __('admin.product') }}</p><h1>{{ __('admin.edit_product') }}</h1><p class="muted">{{ __('admin.identifiers_immutable') }}</p></div>
    <a class="button button-secondary" href="{{ route('admin.products.show', $product) }}">{{ __('admin.back_to_details') }}</a>
</div>
@if($errors->any())<div class="alert-error" role="alert"><strong>{{ __('admin.could_not_save') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<article class="card form-card">
    <div class="grid" style="margin-top:0">
        <div><span class="muted">Slug</span><p><code>{{ $product->slug }}</code></p></div>
        <div><span class="muted">{{ __('admin.license_identifier') }}</span><p><code>{{ $product->license_product_slug }}</code></p></div>
    </div>
    <form method="post" action="{{ route('admin.products.update', $product) }}" class="form-grid">
        @csrf @method('PUT')
        <label class="field field-wide">{{ __('admin.product_name') }}<input name="name" maxlength="190" required value="{{ old('name', $product->name) }}"></label>
        <label class="field">Status<select name="status" required>
            @if($product->licenses_count === 0)<option value="draft" @selected(old('status', $product->status) === 'draft')>{{ __('admin.draft') }}</option>@endif
            <option value="active" @selected(old('status', $product->status) === 'active')>{{ __('admin.active') }}</option>
            <option value="archived" @selected(old('status', $product->status) === 'archived')>{{ __('admin.archived') }}</option>
        </select><small>{{ __('admin.archive_preserves_records') }}</small></label>
        <label class="field">{{ __('admin.type') }}<input value="{{ __('admin.'.$product->type) }}" disabled><small>{{ __('admin.type_fixed') }}</small></label>
        <label class="field field-wide">{{ __('admin.description') }}<textarea name="description" maxlength="5000">{{ old('description', $product->description) }}</textarea></label>
        <label class="field field-wide">{{ __('admin.change_reason') }}<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">{{ __('admin.save_changes') }}</button></div>
    </form>
</article>
@endsection
