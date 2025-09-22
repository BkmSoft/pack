<?php
namespace VoltRun\AuthClient\Infrastructure\Authorization;

use Illuminate\Contracts\Cache\Repository as Cache;

final class RedisAuthorizationCache
{
    public function __construct(
        private Cache $cache,
        private string $prefix = 'authz:',
    ) {}

    private function keyList(string $sub, ?string $tenant, string $guard): string
    {
        return "{$this->prefix}perm:list:$sub:".($tenant ?? '_').":$guard";
    }

    private function keyVer(string $sub, ?string $tenant, string $guard): string
    {
        return "{$this->prefix}perm:ver:$sub:".($tenant ?? '_').":$guard";
    }

    public function save(string $sub, ?string $tenant, string $guard, array $names, string $ver, int $ttl): void
    {
        sort($names);
        $this->cache->put($this->keyList($sub, $tenant, $guard), $names, $ttl);
        $this->cache->put($this->keyVer($sub, $tenant, $guard),  $ver,   $ttl);
    }

    public function getList(string $sub, ?string $tenant, string $guard): ?array
    {
        return $this->cache->get($this->keyList($sub, $tenant, $guard));
    }

    public function getVer(string $sub, ?string $tenant, string $guard): ?string
    {
        return $this->cache->get($this->keyVer($sub, $tenant, $guard));
    }

    public function invalidate(string $sub, ?string $tenant, string $guard): void
    {
        $this->cache->forget($this->keyList($sub, $tenant, $guard));
        $this->cache->forget($this->keyVer($sub, $tenant, $guard));
    }
}
