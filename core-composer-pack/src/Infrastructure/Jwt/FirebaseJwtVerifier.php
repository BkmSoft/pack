<?php
namespace VoltRun\AuthClient\Infrastructure\Jwt;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use UnexpectedValueException;
use VoltRun\AuthClient\Domain\Contracts\JwtVerifierInterface;
use VoltRun\AuthClient\Domain\ValueObjects\VerifiedJwt;
use VoltRun\AuthClient\Exceptions\{InvalidTokenException, TokenTypeException};

final class FirebaseJwtVerifier implements JwtVerifierInterface
{
    public function __construct(private readonly array $config)
    {
        JWT::$leeway = (int)($this->config['jwt']['leeway'] ?? 30);
    }

    public function verify(string $jwt, ?string $expectedType = 'access'): VerifiedJwt
    {
        try {
            $alg  = (string)($this->config['jwt']['alg'] ?? 'HS256');
            $key  = new Key((string)$this->config['jwt']['secret'], $alg);
            /** @var array<string,mixed> $decoded */
            $decoded = (array) JWT::decode($jwt, $key);
        } catch (UnexpectedValueException $e) {
            throw new InvalidTokenException('Invalid token: '.$e->getMessage(), 0, $e);
        }

        $iss = $this->config['jwt']['issuer']   ?? null;
        $aud = $this->config['jwt']['audience'] ?? null;

        if ($iss !== null && (($decoded['iss'] ?? null) !== $iss)) {
            throw new InvalidTokenException('Invalid issuer');
        }
        if ($aud !== null && (($decoded['aud'] ?? null) !== $aud)) {
            throw new InvalidTokenException('Invalid audience');
        }

        if ($expectedType !== null && (($decoded['typ'] ?? null) !== $expectedType)) {
            throw new TokenTypeException('Invalid token type');
        }

        $jti = (string)($decoded['jti'] ?? '');
        $sub = (string)($decoded['sub'] ?? '');
        if ($jti === '' || $sub === '') {
            throw new InvalidTokenException('Missing jti or sub');
        }

        return new VerifiedJwt($jti, $sub, $decoded);
    }
}
