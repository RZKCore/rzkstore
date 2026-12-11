<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Support\RuntimeSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AdminSettingsController
{
    public function index(): View
    {
        return view('admin.settings', [
            'settings' => [
                'application_name' => config('app.name'),
                'application_url' => config('app.url'),
                'timezone' => config('app.timezone'),
                'admin_locale' => config('services.rzkstore.admin_locale', 'pt_BR'),
                'repository' => config('services.rzkstore.repository'),
                'channel' => config('services.rzkstore.update_channel'),
                'updater_enabled' => (bool) config('services.rzkstore.updater_enabled'),
                'github_token_configured' => filled(config('services.rzkstore.token')),
                'mailer' => config('mail.default'),
                'mail_host' => config('mail.mailers.smtp.host'),
                'mail_port' => config('mail.mailers.smtp.port'),
                'mail_username' => config('mail.mailers.smtp.username'),
                'mail_password_configured' => filled(config('mail.mailers.smtp.password')),
                'mail_security' => match (config('mail.mailers.smtp.scheme')) {
                    'smtps' => 'ssl',
                    null, '' => 'none',
                    default => 'tls',
                },
                'mail_from_address' => config('mail.from.address'),
                'mail_from_name' => config('mail.from.name'),
            ],
        ]);
    }

    public function update(Request $request, RuntimeSettings $runtimeSettings): RedirectResponse
    {
        $previousPreviewKey = $this->previewCacheKey(
            (string) config('services.rzkstore.repository'),
            (string) config('services.rzkstore.update_channel'),
        );
        $data = $request->validate([
            'application_name' => ['required', 'string', 'max:100'],
            'application_url' => ['required', 'url:https', 'max:255'],
            'timezone' => ['required', 'string', Rule::in(timezone_identifiers_list())],
            'admin_locale' => ['required', 'in:pt_BR,en'],
            'repository' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/'],
            'channel' => ['required', 'in:stable,rc,beta,alpha'],
            'github_token' => ['nullable', 'string', 'max:2000'],
            'clear_github_token' => ['nullable', 'boolean'],
            'updater_enabled' => ['nullable', 'boolean'],
            'mailer' => ['required', 'in:smtp,log'],
            'mail_host' => ['required_if:mailer,smtp', 'nullable', 'string', 'max:190'],
            'mail_port' => ['required_if:mailer,smtp', 'nullable', 'integer', 'between:1,65535'],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:2000'],
            'clear_mail_password' => ['nullable', 'boolean'],
            'mail_security' => ['required', 'in:tls,ssl,none'],
            'mail_from_address' => ['required', 'email', 'max:190'],
            'mail_from_name' => ['required', 'string', 'max:190'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $settings = [
                'app.name' => $data['application_name'],
                'app.url' => rtrim($data['application_url'], '/'),
                'app.timezone' => $data['timezone'],
                'app.admin_locale' => $data['admin_locale'],
                'updates.repository' => $data['repository'],
                'updates.channel' => $data['channel'],
                'updates.enabled' => $request->boolean('updater_enabled') ? '1' : '0',
                'mail.mailer' => $data['mailer'],
                'mail.host' => $data['mail_host'] ?? '',
                'mail.port' => (string) ($data['mail_port'] ?? 0),
                'mail.username' => $data['mail_username'] ?? '',
                'mail.security' => $data['mail_security'],
                'mail.from_address' => $data['mail_from_address'],
                'mail.from_name' => $data['mail_from_name'],
            ];

            foreach ($settings as $key => $value) {
                SystemSetting::write($key, $value);
            }

            if ($request->boolean('clear_github_token')) {
                SystemSetting::write('updates.github_token', '');
            } elseif (filled($data['github_token'] ?? null)) {
                SystemSetting::write('updates.github_token', $data['github_token']);
            }

            if ($request->boolean('clear_mail_password')) {
                SystemSetting::write('mail.password', '');
            } elseif (filled($data['mail_password'] ?? null)) {
                SystemSetting::write('mail.password', $data['mail_password']);
            }
        });

        $runtimeSettings->apply();
        Cache::forget($previousPreviewKey);
        Cache::forget($this->previewCacheKey(
            (string) config('services.rzkstore.repository'),
            (string) config('services.rzkstore.update_channel'),
        ));

        return back()->with('status', __('admin.settings_saved'));
    }

    private function previewCacheKey(string $repository, string $channel): string
    {
        return 'rzkstore:update-preview:' . hash('sha256', trim($repository) . '|' . strtolower(trim($channel)));
    }

    public function sendTestEmail(RuntimeSettings $runtimeSettings): RedirectResponse
    {
        $runtimeSettings->apply();
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors(['mail_test' => __('admin.smtp_required_for_test')]);
        }

        try {
            Mail::raw(__('admin.mail_test_body'), function ($message): void {
                $message->to(auth()->user()->email)->subject(__('admin.mail_test_subject'));
            });
        } catch (Throwable) {
            return back()->withErrors(['mail_test' => __('admin.mail_test_failed')]);
        }

        return back()->with('status', __('admin.mail_test_sent', ['email' => auth()->user()->email]));
    }
}
