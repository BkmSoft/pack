<?php
namespace VoltRun\AuthClient\Infrastructure\Authorization;

use GuzzleHttp\ClientInterface;
use VoltRun\AuthClient\Domain\Contracts\AuthorizationGatewayInterface;

final class HttpAuthorizationGateway implements AuthorizationGatewayInterface
{
    /** basit LRU (process içi) */
    private array $lru = []; // key => ['ver'=>string, 'names'=>array, 'ts'=>int]

    public function __construct(
        private readonly RedisAuthorizationCache $cache,
        private readonly ?ClientInterface $http, // base_url null ise null gelir
        private readonly ?string $baseUrl,
        private readonly int $redisTtl = 1800,
        private readonly int $lruTtl   = 60,
    ) {}

    private function lruKey(string $subj, ?string $tenant, string $guard): string
    {
        return $subj.'|'.($tenant ?? '_').'|'.$guard;
    }

    private function lruGet(string $key): ?array
    {
        $hit = $this->lru[$key] ?? null;
        if (!$hit) return null;
        if ((time() - $hit['ts']) > $this->lruTtl) { unset($this->lru[$key]); return null; }
        return $hit;
    }

    private function lruPut(string $key, array $names, string $ver): void
    {
        $this->lru[$key] = ['names'=>$names, 'ver'=>$ver, 'ts'=>time()];
    }

    /** token'daki perm_ver sinyalini okuyup tazelik kontrolünde kullanmak istersen param geç */
    private function ensureNames(string $subject, string $guard, ?string $tenantId, ?string $tokenVer): array
    {
        $k = $this->lruKey($subject, $tenantId, $guard);

        // 1) LRU
        $lru = $this->lruGet($k);
        if ($lru && (!$tokenVer || $lru['ver'] === $tokenVer)) {
            return $lru['names'];
        }

        // 2) Redis
        $redisVer = $this->cache->getVer($subject, $tenantId, $guard);
        if ($redisVer && (!$tokenVer || $redisVer === $tokenVer)) {
            $names = $this->cache->getList($subject, $tenantId, $guard) ?? [];
            $this->lruPut($k, $names, $redisVer);
            return $names;
        }

        // 3) PDP (opsiyonel) – base_url tanımlıysa
        if ($this->http && $this->baseUrl) {
            $res = $this->http->request('GET', rtrim($this->baseUrl, '/').'/api/authz/effective', [
                'query' => ['subject'=>$subject, 'guard'=>$guard, 'tenant_id'=>$tenantId],
                'timeout' => 0.25,
            ]);
            $data  = json_decode((string)$res->getBody(), true);
            $names = $data['names'] ?? [];
            $ver   = (string)($data['ver'] ?? '');
            if ($ver !== '') {
                $this->cache->save($subject, $tenantId, $guard, $names, $ver, $this->redisTtl);
                $this->lruPut($k, $names, $ver);
            }

            return $names;
        }

        // Base_url yoksa ve Redis'te veri yoksa: boş dizi (fail-closed mantığı üst katmanda verilir)
        return $this->cache->getList($subject, $tenantId, $guard) ?? [];
    }

    public function can(string $subject, string $permission, string $guard, ?string $tenantId = null): bool
    {
        $tokenVer = request()->attributes->get('authclient.jwt_payload')['perm_ver'] ?? null;
        $names = $this->ensureNames($subject, $guard, $tenantId, $tokenVer);
        return in_array($permission, $names, true);
    }

    public function canAny(string $subject, array $permissionNames, string $guard, ?string $tenantId = null): bool
    {
        if (!$permissionNames) return false;
        $tokenVer = request()->attributes->get('authclient.jwt_payload')['perm_ver'] ?? null;
        $names = $this->ensureNames($subject, $guard, $tenantId, $tokenVer);
        $set = array_flip($names);
        foreach ($permissionNames as $p) if (isset($set[$p])) return true;
        return false;
    }

    public function canAll(string $subject, array $permissionNames, string $guard, ?string $tenantId = null): bool
    {
        if (!$permissionNames) return false;
        $tokenVer = request()->attributes->get('authclient.jwt_payload')['perm_ver'] ?? null;
        $names = $this->ensureNames($subject, $guard, $tenantId, $tokenVer);
        $set = array_flip($names);
        foreach ($permissionNames as $p) if (!isset($set[$p])) return false;
        return true;
    }
}
