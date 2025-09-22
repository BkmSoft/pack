<?php
namespace VoltRun\AuthClient\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CorrelationIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $request->header('X-Correlation-ID')
            ?? $request->header('X-Request-ID')
            ?? 'req-' . uniqid();

        $request->headers->set('X-Correlation-ID', $correlationId);

        $response = $next($request);

        if ($response instanceof Response) {
            $response->headers->set('X-Correlation-ID', $correlationId);
        }

        return $response;
    }
}
