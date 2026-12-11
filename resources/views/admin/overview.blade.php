@extends('admin.layout')
@section('title', __('admin.overview'))
@section('content')
<p class="muted">RZKSTORE / {{ __('admin.panel') }}</p>
<h1>{{ __('admin.overview') }}</h1>
<p class="muted">{{ __('admin.dashboard_summary') }}</p>
<div class="grid">
    <article class="card"><span class="muted">{{ __('admin.products') }}</span><div class="value">{{ $products }}</div></article>
    <article class="card"><span class="muted">{{ __('admin.licenses') }}</span><div class="value">{{ $licenses }}</div></article>
    <article class="card"><span class="muted">{{ __('admin.active_licenses') }}</span><div class="value">{{ $activeLicenses }}</div></article>
</div>
<article class="card">
    <h2>{{ __('admin.recent_updates') }}</h2>
    @if($updates->isEmpty())<p class="muted">{{ __('admin.no_updates') }}</p>
    @else<table><thead><tr><th>{{ __('admin.destination') }}</th><th>{{ __('admin.version') }}</th><th>{{ __('admin.status') }}</th><th>{{ __('admin.started') }}</th></tr></thead><tbody>
        @foreach($updates as $update)<tr><td>{{ $update->product?->name ?? 'RZKStore' }}</td><td>{{ $update->to_version }}</td><td><span class="pill">{{ $update->status }}</span></td><td>{{ $update->started_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') }}</td></tr>@endforeach
    </tbody></table>@endif
</article>
@endsection
