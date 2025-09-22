<?php
namespace VoltRun\AuthClient\Infrastructure\Security;

use InvalidArgumentException;
use RuntimeException;
use VoltRun\AuthClient\Domain\Contracts\PasswordHasherInterface;

final class Argon2idPasswordHasher implements PasswordHasherInterface
{
    public function __construct(private array $config) {}

    public function hash(string $plain): string
    {
        $pepperId = $this->config['password']['pepper_id'];
        $pepper   = $this->getPepper($pepperId);
        $p        = $this->config['password']['argon2id'];
        $opts     = ['memory_cost'=>(int)$p['memory_cost'],'time_cost'=>(int)$p['time_cost'],'threads'=>(int)$p['threads']];
        $native   = password_hash($plain.$pepper, PASSWORD_ARGON2ID, $opts);

        return sprintf('$%s$argon2id$m=%d,t=%d,p=%d$pepperId=%s$%s',
            $this->config['password']['version'], $opts['memory_cost'],$opts['time_cost'],$opts['threads'], $pepperId, $native
        );
    }

    public function verify(string $plain, string $hashed): bool
    {
        [$ver,,$params,$pepperPart,$payload] = $this->explode($hashed);
        $pepperId = substr($pepperPart, strlen('pepperId='));
        return password_verify($plain.$this->getPepper($pepperId), $payload);
    }

    public function needsRehash(string $hashed): bool
    {
        [$ver,,$params,$pepperPart,$payload] = $this->explode($hashed);
        $cur = $this->config['password']['argon2id'];
        $opts = ['memory_cost'=>(int)$cur['memory_cost'],'time_cost'=>(int)$cur['time_cost'],'threads'=>(int)$cur['threads']];
        if ($ver !== $this->config['password']['version']) return true;
        if (substr($pepperPart,9) !== $this->config['password']['pepper_id']) return true;
        return password_needs_rehash($payload, PASSWORD_ARGON2ID, $opts);
    }

    private function explode(string $h): array
    {
        $parts = explode('$', $h);
        if (count($parts) < 6) {
            throw new InvalidArgumentException('Invalid hash format');
        }

        $payload = implode('$', array_slice($parts, 5));
        return [$parts[1], $parts[2], $parts[3], $parts[4], $payload];
    }

    private function getPepper(string $id): string
    {
        $raw = ($this->config['password']['peppers'] ?? [])[$id] ?? null;
        if (!$raw) throw new RuntimeException("Pepper {$id} missing");
        return $this->decode($raw);
    }
    private function decode(string $raw): string
    {
        if (str_starts_with($raw, 'base64:')) {
            $b = base64_decode(substr($raw,7), true);
            if ($b === false) throw new RuntimeException('Invalid base64 key');
            return $b;
        }
        return $raw;
    }
}
