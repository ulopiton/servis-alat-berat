<?php

namespace App\Http\Middleware;

use App\Services\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header('X-Request-Id');
        $requestId = preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming) === 1 ? $incoming : (string) Str::uuid();
        $startedAt = hrtime(true);

        Log::shareContext([
            'request_id' => $requestId,
            'user_id' => $request->user()?->getAuthIdentifier(),
        ]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        if (! $request->isMethodSafe()) {
            AuditLog::record('request.completed', 'route', $request->route()?->getName(), $this->outcome($response), [
                'method' => $request->method(),
                'status' => $response->getStatusCode(),
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
            ]);
        }

        return $response;
    }

    private function outcome(Response $response): string
    {
        return match (true) {
            $response->getStatusCode() >= 500 => 'error',
            $response->getStatusCode() >= 400 => 'rejected',
            default => 'success',
        };
    }
}
