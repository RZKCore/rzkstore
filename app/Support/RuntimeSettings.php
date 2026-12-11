<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class RuntimeSettings
{
    public function apply(): void
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }

            $settings = SystemSetting::query()->get()->keyBy('setting_key');
            $value = static fn (string $key, mixed $fallback): mixed => $settings->has($key)
                ? $settings->get($key)->value
                : $fallback;
            $mailSecurity = $settings->has('mail.security')
                ? match ($value('mail.security', 'tls')) {
                    'ssl' => 'smtps',
                    'none' => null,
                    default => 'smtp',
                }
                : config('mail.mailers.smtp.scheme');

            config([
                'app.name' => $value('app.name', config('app.name')),
                'app.url' => $value('app.url', config('app.url')),
                'app.timezone' => $value('app.timezone', config('app.timezone')),
                'services.rzkstore.admin_locale' => $value('app.admin_locale', 'pt_BR'),
                'services.rzkstore.repository' => $value('updates.repository', config('services.rzkstore.repository')),
                'services.rzkstore.update_channel' => $value('updates.channel', config('services.rzkstore.update_channel')),
                'services.rzkstore.updater_enabled' => filter_var($value('updates.enabled', config('services.rzkstore.updater_enabled')), FILTER_VALIDATE_BOOL),
                'services.rzkstore.token' => $value('updates.github_token', config('services.rzkstore.token')),
                'mail.default' => $value('mail.mailer', config('mail.default')),
                'mail.mailers.smtp.host' => $value('mail.host', config('mail.mailers.smtp.host')),
                'mail.mailers.smtp.port' => (int) $value('mail.port', config('mail.mailers.smtp.port')),
                'mail.mailers.smtp.username' => $value('mail.username', config('mail.mailers.smtp.username')),
                'mail.mailers.smtp.password' => $value('mail.password', config('mail.mailers.smtp.password')),
                'mail.mailers.smtp.scheme' => $mailSecurity,
                'mail.mailers.smtp.url' => $settings->has('mail.host') ? null : config('mail.mailers.smtp.url'),
                'mail.from.address' => $value('mail.from_address', config('mail.from.address')),
                'mail.from.name' => $value('mail.from_name', config('mail.from.name')),
            ]);
            $timezone = (string) config('app.timezone', 'UTC');
            if (in_array($timezone, timezone_identifiers_list(), true)) {
                date_default_timezone_set($timezone);
            }
        } catch (Throwable) {
            // Settings are optional before installation and must never prevent boot.
        }
    }
}
