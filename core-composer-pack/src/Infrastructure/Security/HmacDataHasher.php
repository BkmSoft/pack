<?php
namespace VoltRun\AuthClient\Infrastructure\Security;

use RuntimeException;
use VoltRun\AuthClient\Domain\Contracts\DataHasherInterface;

final class HmacDataHasher implements DataHasherInterface
{
    public function __construct(private array $config) {}
    public function hashDeterministic(string $value): string
    {
        $key  = $this->key();
        $algo = $this->config['hmac']['algo'] ?? 'sha256';
        $enc  = $this->config['hmac']['encoding'] ?? 'base64';
        $v    = trim(mb_strtolower($value,'UTF-8'));
        $h    = hash_hmac($algo, $v, $key, true);
        return $enc === 'hex' ? bin2hex($h) : base64_encode($h);
    }
    private function key(): string
    {
        $raw = (string)($this->config['hmac']['key'] ?? '');
        if ($raw === '') throw new RuntimeException('HMAC key missing');
        if (str_starts_with($raw,'base64:')) {
            $b = base64_decode(substr($raw,7), true);
            if ($b === false) throw new RuntimeException('Invalid base64 HMAC key');
            return $b;
        }
        return $raw;
    }
}
