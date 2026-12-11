<?php

namespace App\Http\Middleware;

use App\Models\AdminAuditEvent;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditAdminMutation
{
    public function handle(Request $request, \Closure $next): Response
    {
        if (! $request->isMethod('POST') && ! $request->isMethod('PUT') && ! $request->isMethod('PATCH') && ! $request->isMethod('DELETE')) {
            return $next($request);
        }

        $route = $request->route();
        $subjectType = null;
        $subjectId = null;
        $subjectModel = null;
        if ($route instanceof Route) {
            foreach ($route->parameters() as $parameter) {
                if ($parameter instanceof \Illuminate\Database\Eloquent\Model) {
                    $subjectModel = $parameter;
                    $subjectType = class_basename($parameter);
                    $subjectId = $parameter->getKey();
                    break;
                }
            }
        }

        $ip = $request->ip();
        $metadata = $this->safeMetadata($request);
        $before = $this->snapshot($subjectModel);
        if ($before !== []) $metadata['before'] = $before;
        $event = AdminAuditEvent::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => (string) ($route?->getName() ?? $request->method()),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'outcome' => 'started',
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
            'metadata' => $metadata,
        ]);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException) {
                $event->forceFill([
                    'outcome' => 'rejected',
                    'http_status' => $request->expectsJson() ? ($exception->status ?? 422) : 302,
                ])->save();
            } else {
                $event->forceFill(['outcome' => 'failed', 'http_status' => 500])->save();
            }
            throw $exception;
        }

        $hasValidationErrors = $request->hasSession() && $request->session()->has('errors');
        $outcome = $response->getStatusCode() >= 500
            ? 'failed'
            : (($response->isSuccessful() || $response->isRedirection()) && ! $hasValidationErrors ? 'succeeded' : 'rejected');
        $metadata = $event->metadata ?? [];
        $after = $this->snapshot($subjectModel);
        if ($after !== []) {
            $metadata['after'] = $after;
            if ($before !== []) {
                $metadata['changed_fields'] = array_values(array_keys(array_filter(
                    $after,
                    fn ($value, $key): bool => ($before[$key] ?? null) !== $value,
                    ARRAY_FILTER_USE_BOTH,
                )));
            }
        }
        $event->forceFill(['outcome' => $outcome, 'http_status' => $response->getStatusCode(), 'metadata' => $metadata])->save();

        return $response;
    }

    private function safeMetadata(Request $request): array
    {
        $metadata = [];
        if ($request->route()?->getName() === 'admin.settings.update') {
            $metadata['settings_changed'] = array_values(array_filter([
                'app.name' => $request->filled('application_name'),
                'app.url' => $request->filled('application_url'),
                'app.timezone' => $request->filled('timezone'),
                'app.admin_locale' => $request->filled('admin_locale'),
                'updates.repository' => $request->filled('repository'),
                'updates.channel' => $request->filled('channel'),
                'updates.enabled' => true,
                'updates.github_token' => $request->filled('github_token') || $request->boolean('clear_github_token'),
                'mail.mailer' => $request->filled('mailer'),
                'mail.host' => $request->filled('mail_host'),
                'mail.port' => $request->filled('mail_port'),
                'mail.username' => $request->filled('mail_username'),
                'mail.password' => $request->filled('mail_password') || $request->boolean('clear_mail_password'),
                'mail.security' => $request->filled('mail_security'),
                'mail.from_address' => $request->filled('mail_from_address'),
                'mail.from_name' => $request->filled('mail_from_name'),
            ], static fn (bool $changed): bool => $changed));
        }
        foreach (['type', 'status', 'channel', 'expires_at'] as $key) {
            $value = $request->input($key);
            if (is_string($value)) {
                $metadata[$key] = mb_substr($value, 0, 100);
            }
        }
        foreach (['version', 'activation_limit', 'product_id', 'activation_id'] as $key) {
            $value = $request->input($key);
            if (is_scalar($value) && (string) $value !== '') {
                $metadata[$key] = mb_substr((string) $value, 0, 100);
            }
        }
        $activation = $request->route('activation');
        if ($activation instanceof LicenseActivation) {
            $metadata['activation_id'] = $activation->getKey();
            $metadata['site_host'] = mb_substr($activation->site_host, 0, 253);
        }
        $reason = $request->input('reason');
        if (is_string($reason) && trim($reason) !== '') {
            $metadata['reason'] = mb_substr(trim($reason), 0, 500);
        }

        return $metadata;
    }

    private function snapshot(mixed $subject): array
    {
        if (! $subject instanceof License && ! $subject instanceof Product) return [];
        $subject = $subject->fresh();
        if (! $subject) return [];

        if ($subject instanceof Product) {
            return [
                'name' => $subject->name,
                'description' => $subject->description,
                'status' => $subject->status,
            ];
        }

        return [
            'status' => $subject->status,
            'customer_name' => $subject->customer_name,
            'customer_email' => $subject->customer_email,
            'activation_limit' => $subject->activation_limit,
            'expires_at' => $subject->expires_at?->toIso8601String(),
        ];
    }
}
