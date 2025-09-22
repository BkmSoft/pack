<?php
namespace VoltRun\AuthClient\Domain\ValueObjects;

final class VerifiedJwt
{
    public function __construct(
        public readonly string $jti,
        public readonly string $sub,
        public readonly array $claims
    ) {}
}
