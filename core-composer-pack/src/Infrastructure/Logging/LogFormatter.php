<?php
namespace VoltRun\AuthClient\Infrastructure\Logging;

class LogFormatter
{
    private array $config;

    public function __construct()
    {
        $this->config = config('authclient.logging');
    }

    public function format(array $logData): array
    {
        return [
            'service' => $this->config['service']['name'],
            'function' => $this->extractFunction($logData),
            'level' => strtoupper($logData['level']),
            'action' => strtoupper($logData['action']),
            'entity' => ucfirst($logData['entity']),
            'entityId' => $logData['entityId'],
            'userId' => $logData['userId'] ?? $this->getCurrentUserId(),
            'message' => $logData['message'],
            'before' => $this->sanitizeData($logData['before'] ?? []),
            'after' => $this->sanitizeData($logData['after'] ?? []),
            'exception' => $this->formatException($logData['exception'] ?? null),
            'correlationId' => $logData['correlationId'] ?? $this->getCorrelationId(),
            'timestamp' => now()->format('Y-m-d\TH:i:s.v\Z'),
            'request' => $logData['requestData'] ?? $this->getRequestData(),
            'response' => $logData['responseData'] ?? [],
            'environment' => $this->config['service']['environment'],
        ];
    }

    private function extractFunction(array $logData): string
    {
        if (isset($logData['function'])) {
            return $logData['function'];
        }

        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);

        foreach ($trace as $frame) {
            if (isset($frame['class']) && isset($frame['function'])) {
                $className = $frame['class'];
                if (str_contains($className, 'UseCase') ||
                    str_contains($className, 'Service') ||
                    str_contains($className, 'Controller')) {
                    return $frame['function'];
                }
            }
        }

        return 'unknown';
    }

    private function sanitizeData(array $data): array
    {
        if (empty($data)) return [];

        $sensitiveFields = $this->config['security']['sensitive_fields'];
        $maxSize = $this->config['security']['max_data_size'];

        // Recursive sanitization for nested arrays
        $data = $this->recursiveSanitize($data, $sensitiveFields);

        $serialized = json_encode($data);
        if (strlen($serialized) > $maxSize) {
            return [
                '_truncated' => true,
                '_original_size' => strlen($serialized),
                '_sample' => array_slice($data, 0, 3, true)
            ];
        }

        return $data;
    }

    private function recursiveSanitize(array $data, array $sensitiveFields): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // If the key itself is sensitive, mask the entire array
                if (in_array($key, $sensitiveFields)) {
                    $data[$key] = '***MASKED***';
                } else {
                    // Otherwise, recursively sanitize the array contents
                    $data[$key] = $this->recursiveSanitize($value, $sensitiveFields);
                }
            } elseif (in_array($key, $sensitiveFields)) {
                $data[$key] = '***MASKED***';
            }
        }
        return $data;
    }

    private function formatException(?\Throwable $exception): ?array
    {
        if (!$exception) return null;

        return [
            'class' => get_class($exception),
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => array_slice($exception->getTrace(), 0, 5),
        ];
    }

    private function getRequestData(): array
    {
        if (app()->runningInConsole()) {
            return [
                'context' => 'console',
                'command' => $_SERVER['argv'][1] ?? 'unknown'
            ];
        }

        if (!request()) return [];

        return [
            'ip' => request()->ip(),
            'userAgent' => request()->userAgent(),
            'method' => request()->method(),
            'url' => request()->fullUrl(),
        ];
    }

    private function getCorrelationId(): string
    {
        return request()?->header('X-Request-ID')
            ?? request()?->header('X-Correlation-ID')
            ?? 'req-' . uniqid();
    }

    private function getCurrentUserId(): ?string
    {
        return auth()?->id() ?? request()?->header('X-User-ID');
    }
}
