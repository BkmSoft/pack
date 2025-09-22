<?php
namespace VoltRun\AuthClient\Infrastructure\TokenStore;

use Illuminate\Support\Facades\Redis;
use VoltRun\AuthClient\Domain\Contracts\TokenStoreInterface;

final class RedisTokenStore implements TokenStoreInterface
{
    public function __construct(private readonly string $prefix)
    {
    }

    private function keyAccess(string $jti): string  { return "{$this->prefix}:access:{$jti}"; }
    private function keyRefresh(string $jti): string { return "{$this->prefix}:refresh:{$jti}"; }
    private function keyRevoked(string $jti): string { return "{$this->prefix}:revoked:{$jti}"; }

    public function isValid(string $jti): bool
    {
        if (Redis::exists($this->keyRevoked($jti)) > 0) return false;
        if (Redis::exists($this->keyAccess($jti))  > 0) return true;
        if (Redis::exists($this->keyRefresh($jti)) > 0) return true;
        return false;
    }
}
