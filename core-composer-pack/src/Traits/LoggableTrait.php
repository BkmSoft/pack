<?php
namespace VoltRun\AuthClient\Traits;

use Throwable;
use VoltRun\AuthClient\Domain\Contracts\LogServiceInterface;

trait LoggableTrait
{
    protected function logDebug(string $action, string $entity, string $message, array $context = []): void
    {
        app(LogServiceInterface::class)->debug($action, $entity, $message, $context);
    }

    protected function logInfo(string $action, string $entity, string $message, array $context = []): void
    {
        app(LogServiceInterface::class)->info($action, $entity, $message, $context);
    }

    protected function logWarn(string $action, string $entity, string $message, array $context = []): void
    {
        app(LogServiceInterface::class)->warn($action, $entity, $message, $context);
    }

    protected function logError(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void
    {
        app(LogServiceInterface::class)->error($action, $entity, $message, $exception, $context);
    }

    protected function logFatal(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void
    {
        app(LogServiceInterface::class)->fatal($action, $entity, $message, $exception, $context);
    }
}
