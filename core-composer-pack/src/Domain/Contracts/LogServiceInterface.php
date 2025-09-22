<?php
namespace VoltRun\AuthClient\Domain\Contracts;

use Throwable;

interface LogServiceInterface
{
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
    ): void;

    public function debug(string $action, string $entity, string $message, array $context = []): void;
    public function info(string $action, string $entity, string $message, array $context = []): void;
    public function warn(string $action, string $entity, string $message, array $context = []): void;
    public function error(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void;
    public function fatal(string $action, string $entity, string $message, ?Throwable $exception = null, array $context = []): void;
}
