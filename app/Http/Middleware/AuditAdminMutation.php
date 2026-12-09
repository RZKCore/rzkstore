<?php

namespace App\Http\Middleware;

use App\Models\AdminAuditEvent;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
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
        if ($route instanceof Route) {
            foreach ($route->parameters() as $parameter) {
                if ($parameter instanceof \Illuminate\Database\Eloquent\Model) {
                    $subjectType = class_basename($parameter);
                    $subjectId = $parameter->getKey();
                    break;
                }
            }
        }

        $ip = $request->ip();
        $event = AdminAuditEvent::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => (string) ($route?->getName() ?? $request->method()),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'outcome' => 'started',
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
            'metadata' => $this->safeMetadata($request),
        ]);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $event->forceFill(['outcome' => 'failed', 'http_status' => 500])->save();
            throw $exception;
        }

        $hasValidationErrors = $request->hasSession() && $request->session()->has('errors');
        $outcome = $response->getStatusCode() >= 500
            ? 'failed'
            : (($response->isSuccessful() || $response->isRedirection()) && ! $hasValidationErrors ? 'succeeded' : 'rejected');
        $event->forceFill(['outcome' => $outcome, 'http_status' => $response->getStatusCode()])->save();

        return $response;
    }

    private function safeMetadata(Request $request): array
    {
        $metadata = [];
        foreach (['type', 'status', 'channel'] as $key) {
            $value = $request->input($key);
            if (is_string($value)) {
                $metadata[$key] = mb_substr($value, 0, 100);
            }
        }
        foreach (['version', 'activation_limit', 'product_id'] as $key) {
            $value = $request->input($key);
            if (is_scalar($value) && (string) $value !== '') {
                $metadata[$key] = mb_substr((string) $value, 0, 100);
            }
        }

        return $metadata;
    }
}
