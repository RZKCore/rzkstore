@extends('admin.layout')

@section('title', __('admin.updates'))

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ strtoupper(__('admin.maintenance')) }}</p>
        <h1>{{ __('admin.updates') }}</h1>
        <p class="muted">{{ __('admin.verify_releases') }}</p>
    </div>
</div>

@if(session('status'))
    <div class="alert-success" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert-error" role="alert">{{ $errors->first() }}</div>
@endif

<article class="card form-card preflight-card">
    <div class="section-heading">
        <div>
            <h2>{{ __('admin.hosting_preflight') }}</h2>
            <p class="muted">{{ __('admin.preflight_description') }}</p>
        </div>
        @if($preflightFailures)
            <span class="preflight-badge preflight-fail">{{ __('admin.blockers', ['count' => count($preflightFailures)]) }}</span>
        @else
            <span class="preflight-badge preflight-pass">{{ __('admin.ready_to_update') }}</span>
        @endif
    </div>
    <ul class="preflight-list">
        @foreach($preflightChecks as $check)
            <li>
                <span class="preflight-badge preflight-{{ $check['status'] }}">{{ $check['status'] === 'pass' ? 'OK' : ($check['status'] === 'warning' ? __('admin.attention') : __('admin.failure')) }}</span>
                <div><strong>{{ $check['name'] }}</strong><p class="muted">{{ $check['details'] }}</p></div>
            </li>
        @endforeach
    </ul>
    <p class="muted">{{ __('admin.backup_manual') }}</p>
</article>

<article class="card form-card">
    <div class="section-heading">
        <div>
            <h2>{{ __('admin.server_release') }}</h2>
            <p class="muted">{{ __('admin.connected_repository') }}: <strong>{{ $repository }}</strong> · {{ __('admin.channel') }}: <strong>{{ strtoupper($channel) }}</strong></p>
        </div>
        <div class="actions">
            <span class="status-pill">GitHub Releases</span>
            <a class="button button-secondary" href="{{ route('admin.updates', ['refresh' => 1]) }}">{{ __('admin.verify_now') }}</a>
        </div>
    </div>

    <p class="muted">{{ __('admin.public_repo_help') }}</p>

    @if($previewError)
        <div class="alert-error" role="alert">{{ $previewError }}</div>
    @endif

    @if($preview)
        <div class="grid">
            <div class="card"><span class="muted">{{ __('admin.installed_version') }}</span><div class="value">{{ $installedVersion }}</div></div>
            <div class="card"><span class="muted">{{ __('admin.version') }}</span><div class="value">{{ $preview['version'] }}</div></div>
            <div class="card"><span class="muted">{{ __('admin.channel') }}</span><div class="value">{{ ucfirst($preview['channel']) }}</div></div>
            <div class="card"><span class="muted">{{ __('admin.package') }}</span><div class="value">{{ number_format($preview['size']/1048576, 2) }} MB</div></div>
        </div>
        <p>SHA-256 <code>{{ $preview['sha256'] }}</code></p>
        <p>{{ __('admin.signature') }}: <strong>{{ $preview['verified'] ? __('admin.verified') : __('admin.rejected') }}</strong></p>
        @if($preview['notes'])<div class="card">{{ $preview['notes'] }}</div>@endif
        @if($updateAvailable)
            @if($preflightFailures)
                <div class="alert-error" role="alert">{{ __('admin.resolve_preflight') }}</div>
            @elseif($updaterEnabled)
                <form method="post" action="{{ route('admin.updates.install') }}" style="margin-top:20px">
                    @csrf
                    <label class="field" style="display:flex;flex-direction:row;align-items:flex-start;margin-bottom:14px">
                        <input type="checkbox" name="backup_confirmed" value="1" required style="width:auto;min-height:auto;margin-top:4px">
                        <span>{{ __('admin.backup_confirm') }}</span>
                    </label>
                    <button class="button button-primary" type="submit">{{ __('admin.queue_update') }}</button>
                </form>
                <p class="muted">{{ __('admin.scheduler_help') }} <code>cd {{ base_path() }} &amp;&amp; php artisan rzkstore:update:worker</code>. <code>proc_open</code></p>
            @else
                <p><button class="button button-secondary" disabled>{{ __('admin.updater_disabled') }}</button></p>
                <p class="muted">{{ __('admin.updater_enable_help') }}</p>
            @endif
        @else
            <p class="muted">{{ __('admin.already_current') }}</p>
        @endif

        <form method="post" action="{{ route('admin.updates.simulate') }}" style="margin-top:18px">
            @csrf
            <button class="button button-secondary" type="submit">{{ __('admin.simulation') }}</button>
        </form>
        <p class="muted">{{ __('admin.simulation_help') }}</p>
    @else
        <p class="muted">{{ __('admin.no_valid_package') }}</p>
    @endif
</article>

<article class="card table-card">
    <div class="section-heading">
        <div>
            <h2>{{ __('admin.history') }}</h2>
            <p class="muted">{{ __('admin.updates_history') }}</p>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>{{ __('admin.update_id') }}</th><th>{{ __('admin.destination') }}</th><th>{{ __('admin.from') }}</th><th>{{ __('admin.to') }}</th><th>{{ __('admin.status') }}</th><th>{{ __('admin.stage') }}</th><th>{{ __('admin.date') }}</th></tr></thead>
            <tbody>
                @forelse($updates as $update)
                    <tr>
                        <td>#{{ $update->id }}</td>
                        <td>{{ $update->target_type === 'simulation' ? __('admin.simulation_row') : ($update->product?->name ?? __('admin.rzkstore_script')) }}</td>
                        <td>{{ $update->from_version ?? '—' }}</td>
                        <td>{{ $update->to_version ?? __('admin.pending_release') }}</td>
                        <td><span class="pill">{{ $update->status }}</span></td>
                        <td>
                            {{ $update->stage_label }}
                            @if(in_array($update->status, ['failed', 'rollback_failed'], true) && $update->failure_summary)
                                <details class="update-error"><summary>{{ __('admin.diagnosis') }}</summary><p>{{ $update->failure_summary }}</p></details>
                            @endif
                        </td>
                        <td>{{ $update->started_at?->format(app()->getLocale() === 'en' ? 'm/d/Y H:i' : 'd/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">{{ __('admin.no_updates_executed') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $updates->links() }}</div>
</article>
@endsection
