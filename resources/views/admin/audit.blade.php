@extends('admin.layout')

@section('title', __('admin.admin_audit'))

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ strtoupper(__('admin.security_operations')) }}</p>
        <h1>{{ __('admin.admin_audit') }}</h1>
        <p class="muted">{{ __('admin.audit_description') }}</p>
    </div>
</div>

<article class="card table-card">
    <div class="section-heading">
        <div>
            <h2>{{ __('admin.recent_actions') }}</h2>
            <p class="muted">{{ __('admin.sensitive_not_logged') }}</p>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>{{ __('admin.date') }}</th><th>{{ __('admin.administrator') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.target') }}</th><th>{{ __('admin.result') }}</th><th>{{ __('admin.http') }}</th></tr></thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td>{{ $event->created_at->format(app()->getLocale() === 'en' ? 'm/d/Y H:i:s' : 'd/m/Y H:i:s') }}</td>
                        <td>{{ $event->user?->name ?? __('admin.deleted_account') }}</td>
                        <td><code>{{ $event->action }}</code>@if(!empty($event->metadata['settings_changed']))<br><small class="muted">{{ trans_choice('admin.settings_change_summary', count($event->metadata['settings_changed']), ['count' => count($event->metadata['settings_changed'])]) }}</small>@endif</td>
                        <td>{{ $event->subject_type ? $event->subject_type . ' #' . $event->subject_id : '—' }}</td>
                        <td><span class="pill">{{ $event->outcome }}</span></td>
                        <td>{{ $event->http_status ?? __('admin.in_progress') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">{{ __('admin.no_audit') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $events->links() }}</div>
</article>
@endsection
