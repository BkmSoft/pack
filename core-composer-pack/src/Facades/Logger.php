<?php
namespace VoltRun\AuthClient\Facades;

use Illuminate\Support\Facades\Facade;
use VoltRun\AuthClient\Domain\Contracts\LogServiceInterface;

/**
 * @method static void debug(string $action, string $entity, string $message, array $context = [])
 * @method static void info(string $action, string $entity, string $message, array $context = [])
 * @method static void warn(string $action, string $entity, string $message, array $context = [])
 * @method static void error(string $action, string $entity, string $message, ?\Throwable $exception = null, array $context = [])
 * @method static void fatal(string $action, string $entity, string $message, ?\Throwable $exception = null, array $context = [])
 */
class Logger extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return LogServiceInterface::class;
    }
}
