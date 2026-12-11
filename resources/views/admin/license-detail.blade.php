@extends('admin.layout')
@section('title', __('admin.license_details_title') . ' ' . $license->key_prefix)
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ __('admin.licensing') }} / {{ __('admin.details') }}</p><h1>{{ $license->key_prefix }}…</h1><p class="muted">{{ $license->product->name }} · {{ __('admin.license_key_not_recoverable') }}</p></div>
    <a class="button button-secondary" href="{{ route('admin.licenses') }}">{{ __('admin.back_to_licenses') }}</a>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>{{ __('admin.review_fields') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="grid">
    <article class="card"><span class="muted">{{ __('admin.status') }}</span><div class="value" style="font-size:22px">{{ [ 'active' => __('admin.active_feminine'), 'suspended' => __('admin.suspended'), 'revoked' => __('admin.revoked') ][$license->status] ?? $license->status }}</div></article>
    <article class="card"><span class="muted">{{ __('admin.activations') }}</span><div class="value">{{ $license->activations->count() }} / {{ $license->activation_limit === 0 ? __('admin.unlimited') : $license->activation_limit }}</div></article>
    <article class="card"><span class="muted">{{ __('admin.expiration') }}</span><div class="value" style="font-size:22px">{{ $license->expires_at?->format(app()->getLocale() === 'en' ? 'm/d/Y' : 'd/m/Y') ?? __('admin.indefinite') }}</div></article>
</div>

<article class="card" style="margin-bottom:22px">
    <h2>{{ __('admin.license_details_title') }}</h2>
    <form method="post" action="{{ route('admin.licenses.update', $license) }}" class="form-grid" style="margin-top:18px">
        @csrf
        <label class="field">{{ __('admin.customer_name') }}<input name="customer_name" maxlength="190" value="{{ old('customer_name', $license->customer_name) }}"></label>
        <label class="field">{{ __('admin.customer_email') }}<input name="customer_email" type="email" maxlength="190" value="{{ old('customer_email', $license->customer_email) }}"></label>
        <label class="field">{{ __('admin.activation_limit') }}<input name="activation_limit" type="number" min="0" max="1000" required value="{{ old('activation_limit', $license->activation_limit) }}"><small>{{ __('admin.unlimited_hint') }} {{ __('admin.reduce_limit_hint') }}</small></label>
        <label class="field">{{ __('admin.expiration') }}<input name="expires_at" type="date" value="{{ old('expires_at', $license->expires_at?->format('Y-m-d')) }}"><small>{{ __('admin.lifetime_hint') }}</small></label>
        <label class="field field-wide">{{ __('admin.change_reason') }}<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">{{ __('admin.save_data') }}</button></div>
    </form>
</article>

<article class="card" style="margin-bottom:22px">
    <h2>{{ __('admin.change_status') }}</h2>
    <p class="muted">{{ __('admin.status_preserve_domains') }}</p>
    <form method="post" action="{{ route('admin.licenses.status', $license) }}" class="form-grid">
        @csrf
        <label class="field">{{ __('admin.new_status') }}<select name="status" required>@foreach(($license->status === 'revoked' ? ['revoked' => __('admin.revoked')] : ['active' => __('admin.active_feminine'), 'suspended' => __('admin.suspended'), 'revoked' => __('admin.revoked')]) as $value => $label)<option value="{{ $value }}" @selected(old('status', $license->status) === $value)>{{ $label }}</option>@endforeach</select>@if($license->status === 'revoked')<small>{{ __('admin.revocation_final') }}</small>@endif</label>
        <label class="field">{{ __('admin.reason') }}<textarea name="reason" minlength="8" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="form-actions field-wide"><button class="button button-primary">{{ __('admin.update_status') }}</button></div>
    </form>
</article>

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>{{ __('admin.activated_domains') }}</h2><p class="muted">{{ __('admin.release_selected_domain') }}</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>{{ __('admin.domain') }}</th><th>{{ __('admin.environment') }}</th><th>{{ __('admin.activated_at') }}</th><th>{{ __('admin.last_validation') }}</th><th>{{ __('admin.action') }}</th></tr></thead><tbody>
        @forelse($license->activations as $activation)
            <tr><td>{{ $activation->site_host }}</td><td>{{ $activation->environment }}</td><td>{{ $activation->activated_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') ?? '—' }}</td><td>{{ $activation->last_checked_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') ?? '—' }}</td><td><form method="post" action="{{ route('admin.licenses.activations.release', [$license, $activation->id]) }}">@csrf<label class="field">{{ __('admin.reason') }}<input name="reason" minlength="8" maxlength="500" required placeholder="{{ __('admin.reason_placeholder') }}"></label><button class="button button-secondary button-small" style="margin-top:7px">{{ __('admin.release_domain') }}</button></form></td></tr>
        @empty<tr><td colspan="5" class="empty-state">{{ __('admin.no_activated_domains') }}</td></tr>@endforelse
    </tbody></table></div>
</article>

<article class="card table-card" style="margin-bottom:22px">
    <div class="section-heading"><div><h2>{{ __('admin.license_audit') }}</h2><p class="muted">{{ __('admin.last_50_license_actions') }}</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>{{ __('admin.date') }}</th><th>{{ __('admin.administrator') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.result') }}</th><th>{{ __('admin.changed_fields') }}</th><th>{{ __('admin.reason') }}</th></tr></thead><tbody>
        @forelse($adminEvents as $event)
            <tr><td>{{ $event->created_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') }}</td><td>{{ $event->user?->name ?? __('admin.removed_account') }}</td><td>{{ $event->action }}</td><td>{{ $event->outcome }}</td><td>@foreach(($event->metadata['changed_fields'] ?? []) as $field)<div><strong>{{ $field }}</strong>: {{ $event->metadata['before'][$field] ?? '—' }} → {{ $event->metadata['after'][$field] ?? '—' }}</div>@endforeach @if(isset($event->metadata['activation_id']))<div>{{ __('admin.domain_released') }}: {{ $event->metadata['site_host'] ?? '—' }} ({{ __('admin.activation') }} #{{ $event->metadata['activation_id'] }})</div>@elseif(!count($event->metadata['changed_fields'] ?? []))—@endif</td><td>{{ $event->metadata['reason'] ?? '—' }}</td></tr>
        @empty<tr><td colspan="6" class="empty-state">{{ __('admin.no_audit') }}</td></tr>@endforelse
    </tbody></table></div>
</article>

<article class="card table-card">
    <div class="section-heading"><div><h2>{{ __('admin.validation_events') }}</h2><p class="muted">{{ __('admin.recent_integration_events') }}</p></div></div>
    <div class="table-scroll"><table><thead><tr><th>{{ __('admin.date') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.domain') }}</th><th>{{ __('admin.result') }}</th></tr></thead><tbody>
        @forelse($licenseEvents as $event)
            <tr><td>{{ $event->created_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') }}</td><td>{{ $event->action }}</td><td>{{ $event->site_host ?? '—' }}</td><td>{{ $event->result }}</td></tr>
        @empty<tr><td colspan="4" class="empty-state">{{ __('admin.no_integration_event') }}</td></tr>@endforelse
    </tbody></table></div>
</article>
@endsection
