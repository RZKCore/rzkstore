@extends('admin.layout')

@section('title', __('admin.settings'))

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ __('admin.system') }}</p>
        <h1>{{ __('admin.settings') }}</h1>
        <p class="muted">{{ __('admin.settings_intro') }}</p>
    </div>
</div>

@if(session('status'))<div class="alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert-error" role="alert"><strong>{{ __('admin.review_fields') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form method="post" action="{{ route('admin.settings.update') }}">
    @csrf
    <article class="card form-card" style="margin-bottom:22px">
        <div class="section-heading"><div><h2>{{ __('admin.general_settings') }}</h2><p class="muted">{{ __('admin.general_settings_help') }}</p></div></div>
        <div class="form-grid">
            <label class="field">{{ __('admin.application_name') }}<input name="application_name" required maxlength="100" value="{{ old('application_name', $settings['application_name']) }}"></label>
            <label class="field">{{ __('admin.default_panel_language') }}<select name="admin_locale" required><option value="pt_BR" @selected(old('admin_locale', $settings['admin_locale']) === 'pt_BR')>Português (Brasil)</option><option value="en" @selected(old('admin_locale', $settings['admin_locale']) === 'en')>English</option></select></label>
            <label class="field">{{ __('admin.application_url') }}<input name="application_url" type="url" required maxlength="255" value="{{ old('application_url', $settings['application_url']) }}" placeholder="https://store.example.com"><small>{{ __('admin.application_url_help') }}</small></label>
            <label class="field">{{ __('admin.timezone') }}<input name="timezone" required maxlength="64" value="{{ old('timezone', $settings['timezone']) }}" placeholder="America/Sao_Paulo"></label>
        </div>
    </article>

    <article class="card form-card" style="margin-bottom:22px">
        <div class="section-heading"><div><h2>{{ __('admin.update_settings') }}</h2><p class="muted">{{ __('admin.update_settings_help') }}</p></div></div>
        <div class="form-grid">
            <label class="field">{{ __('admin.github_repository') }}<input name="repository" required maxlength="190" value="{{ old('repository', $settings['repository']) }}" placeholder="RZKCore/rzkstore"></label>
            <label class="field">{{ __('admin.update_channel') }}<select name="channel" required>@foreach(['stable', 'rc', 'beta', 'alpha'] as $channel)<option value="{{ $channel }}" @selected(old('channel', $settings['channel']) === $channel)>{{ strtoupper($channel) }}</option>@endforeach</select></label>
            <label class="field field-wide">{{ __('admin.release_public_key') }}<input readonly value="{{ config('services.rzkstore.public_key') }}"><small>{{ __('admin.release_public_key_help') }}</small></label>
            <label class="field field-wide">{{ __('admin.github_read_token') }}<input type="password" name="github_token" autocomplete="new-password" maxlength="2000" placeholder="{{ $settings['github_token_configured'] ? __('admin.secret_keep_blank') : __('admin.secret_optional') }}"><small>{{ __('admin.github_token_help') }}</small></label>
            @if($settings['github_token_configured'])<label class="field field-wide" style="flex-direction:row;align-items:center"><input type="checkbox" name="clear_github_token" value="1" @checked(old('clear_github_token')) style="width:auto;min-height:auto"> {{ __('admin.clear_github_token') }}</label>@endif
            <label class="field field-wide" style="flex-direction:row;align-items:center"><input type="checkbox" name="updater_enabled" value="1" @checked(old('updater_enabled', $settings['updater_enabled'])) style="width:auto;min-height:auto"> {{ __('admin.enable_server_updater') }}<small>{{ __('admin.enable_server_updater_help') }}</small></label>
        </div>
    </article>

    <article class="card form-card" style="margin-bottom:22px">
        <div class="section-heading"><div><h2>{{ __('admin.email_settings') }}</h2><p class="muted">{{ __('admin.email_settings_help') }}</p></div></div>
        <div class="form-grid">
            <label class="field">{{ __('admin.mailer') }}<select name="mailer" required><option value="smtp" @selected(old('mailer', $settings['mailer']) === 'smtp')>SMTP</option><option value="log" @selected(old('mailer', $settings['mailer']) === 'log')>{{ __('admin.log_mailer') }}</option></select></label>
            <label class="field">{{ __('admin.mail_security') }}<select name="mail_security" required><option value="tls" @selected(old('mail_security', $settings['mail_security']) === 'tls')>TLS / STARTTLS</option><option value="ssl" @selected(old('mail_security', $settings['mail_security']) === 'ssl')>SSL</option><option value="none" @selected(old('mail_security', $settings['mail_security']) === 'none')>{{ __('admin.no_encryption') }}</option></select></label>
            <label class="field">{{ __('admin.smtp_host') }}<input name="mail_host" maxlength="190" value="{{ old('mail_host', $settings['mail_host']) }}" placeholder="smtp.example.com"></label>
            <label class="field">{{ __('admin.smtp_port') }}<input name="mail_port" type="number" min="1" max="65535" value="{{ old('mail_port', $settings['mail_port']) }}"></label>
            <label class="field">{{ __('admin.smtp_username') }}<input name="mail_username" maxlength="190" autocomplete="username" value="{{ old('mail_username', $settings['mail_username']) }}"></label>
            <label class="field">{{ __('admin.smtp_password') }}<input type="password" name="mail_password" maxlength="2000" autocomplete="new-password" placeholder="{{ $settings['mail_password_configured'] ? __('admin.secret_keep_blank') : __('admin.secret_required_by_provider') }}"><small>{{ __('admin.secret_encrypted_help') }}</small></label>
            @if($settings['mail_password_configured'])<label class="field field-wide" style="flex-direction:row;align-items:center"><input type="checkbox" name="clear_mail_password" value="1" @checked(old('clear_mail_password')) style="width:auto;min-height:auto"> {{ __('admin.clear_mail_password') }}</label>@endif
            <label class="field">{{ __('admin.sender_email') }}<input name="mail_from_address" type="email" required maxlength="190" value="{{ old('mail_from_address', $settings['mail_from_address']) }}"></label>
            <label class="field">{{ __('admin.sender_name') }}<input name="mail_from_name" required maxlength="190" value="{{ old('mail_from_name', $settings['mail_from_name']) }}"></label>
            <div class="form-actions field-wide"><button class="button button-primary" type="submit">{{ __('admin.save_settings') }}</button></div>
        </div>
    </article>
</form>

<article class="card form-card">
    <div class="section-heading"><div><h2>{{ __('admin.test_email') }}</h2><p class="muted">{{ __('admin.test_email_help', ['email' => auth()->user()->email]) }}</p></div></div>
    <form method="post" action="{{ route('admin.settings.mail-test') }}">@csrf<button class="button button-secondary" type="submit">{{ __('admin.send_test_email') }}</button></form>
</article>

<article class="card form-card" style="margin-top:22px">
    <h2>{{ __('admin.protected_settings') }}</h2>
    <p class="muted">{{ __('admin.protected_settings_help') }}</p>
</article>
@endsection
