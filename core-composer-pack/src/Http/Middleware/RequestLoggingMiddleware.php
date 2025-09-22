<?php
namespace VoltRun\AuthClient\Http\Middleware;

use VoltRun\AuthClient\Domain\Contracts\LogServiceInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequestLoggingMiddleware
{
    public function __construct(
        private LogServiceInterface $logger
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        if ($this->shouldSkipLogging($request)) {
            return $next($request);
        }

        $correlationId = $request->header('X-Correlation-ID') ?? 'req-' . uniqid();
        $request->headers->set('X-Correlation-ID', $correlationId);

        try {
            $response = $next($request);

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $statusCode = $response->getStatusCode();

            $level = match (true) {
                $statusCode >= 500 => 'ERROR',
                $statusCode >= 400 => 'WARN',
                default => 'INFO'
            };

            $action = match (true) {
                $statusCode >= 500 => 'HTTP_SERVER_ERROR',
                $statusCode >= 400 => 'HTTP_CLIENT_ERROR',
                default => 'HTTP_REQUEST'
            };

            $this->logger->log(
                $level,
                $action,
                'Request',
                sprintf('%s %s (%d)', $request->method(), $request->path(), $statusCode),
                null,
                auth()?->id(),
                [],
                [],
                null,
                $correlationId,
                [
                    'ip' => $request->ip(),
                    'userAgent' => $request->userAgent(),
                    'method' => $request->method(),
                    'url' => $request->fullUrl(),
                ],
                [
                    'status' => $statusCode,
                    'duration' => $duration,
                ],
                ['function' => 'handleRequest']
            );

            return $response;

        } catch (\Throwable $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->error(
                'HTTP_REQUEST_EXCEPTION',
                'Request',
                sprintf('%s %s - Exception', $request->method(), $request->path()),
                $e,
                [
                    'correlationId' => $correlationId,
                    'requestData' => [
                        'ip' => $request->ip(),
                        'method' => $request->method(),
                        'url' => $request->fullUrl(),
                    ],
                    'responseData' => ['duration' => $duration],
                    'metadata' => ['function' => 'handleRequest']
                ]
            );

            throw $e;
        }
    }

    private function shouldSkipLogging(Request $request): bool
    {
        $skipPaths = config('authclient.logging.middleware.skip_paths', []);

        foreach ($skipPaths as $path) {
            if (str_contains($request->path(), $path)) {
                return true;
            }
        }

        return false;
    }
}
