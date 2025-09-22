<?php

namespace VoltRun\AuthClient\Infrastructure\Logging;

class LogSampler
{
    private array $config;

    public function __construct()
    {
        $this->config = config('authclient.logging.sampling', []);
    }

    public function shouldLog(string $level, string $action, string $entity): bool
    {
        if (!$this->config['enabled'] ?? true) {
            return true;
        }

        $rate = $this->config['levels'][$level] ?? $this->config['default_rate'] ?? 1.0;
        return mt_rand() / mt_getrandmax() <= $rate;
    }
}
