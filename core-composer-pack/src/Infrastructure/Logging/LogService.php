<?php

namespace VoltRun\AuthClient\Infrastructure\Logging;

use Throwable;
use VoltRun\AuthClient\Domain\Contracts\LogServiceInterface;

class LogService implements LogServiceInterface
{
    public function __construct(
        private RabbitMQLogPublisher $publisher,
        private LogFormatter         $formatter,
        private LogSampler          $sampler
    )
    {
    }

    public function log(
        string     $level,
        string     $action,
        string     $entity,
        string     $message,
        ?string    $entityId = null,
        ?string    $userId = null,
        array      $before = [],
        array      $after = [],
        ?Throwable $exception = null,
        ?string    $correlationId = null,
        array      $requestData = [],
        array      $responseData = [],
        array      $metadata = []
    ): void
    {
        if (!config('authclient.logging.enabled', true)) {
            return;
        }

        // Log sampling kontrolü
        if (!$this->sampler->shouldLog($level, $action, $entity)) {
            return;
        }

        $logData = [
            'level' => $level,
            'action' => $action,
            'entity' => $entity,
            'message' => $message,
            'entityId' => $entityId,
            'userId' => $userId,
            'before' => $before,
            'after' => $after,
            'exception' => $exception,
            'correlationId' => $correlationId,
            'requestData' => $requestData,
            'responseData' => $responseData,
            'metadata' => $metadata,
        ];

        $formattedLog = $this->formatter->format($logData);
        $this->publisher->publish($formattedLog);
    }

    public function debug(string $action, string $entity, string $message, array $context = []): void
    {
        $this->log('DEBUG', $action, $entity, $message, ...$this->extractContext($context));
    }

    public function info(string $action, string $entity, string $message, array $context = []): void
    {
        $this->log('INFO', $action, $entity, $message, ...$this->extractContext($context));
    }

    public function warn(string $action, string $entity, string $message, array $context = []): void
    {
        $this->log('WARN', $action, $entity, $message, ...$this->extractContext($context));
    }

    public function error(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void
    {
        $this->log('ERROR', $action, $entity, $message, ...$this->extractContext($context, $exception));
    }

    public function fatal(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void
    {
        $this->log('FATAL', $action, $entity, $message, ...$this->extractContext($context, $exception));
    }

    private function extractContext(array $context, ?Throwable $exception = null): array
    {
        return [
            $context['entityId'] ?? null,
            $context['userId'] ?? null,
            $context['before'] ?? [],
            $context['after'] ?? [],
            $exception,
            $context['correlationId'] ?? null,
            $context['requestData'] ?? [],
            $context['responseData'] ?? [],
            $context['metadata'] ?? []
        ];
    }
}
