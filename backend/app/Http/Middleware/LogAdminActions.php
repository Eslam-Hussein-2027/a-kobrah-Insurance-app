<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Audit trail for the dashboard: every change an admin makes (anything but a read) is written to the
 * security log with who, what (route and ids) and the result. Request bodies are not logged.
 */
class LogAdminActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe()) {
            SecurityLog::info('admin.action', [
                'action' => $request->route()?->getName(),
                'ids' => collect($request->route()?->parameters() ?? [])
                    ->map(fn ($value) => is_object($value) && method_exists($value, 'getKey') ? $value->getKey() : $value)
                    ->filter(fn ($value) => is_scalar($value))
                    ->all(),
                'fields' => array_keys($request->except(['password', 'password_confirmation', 'code'])),
                'status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
