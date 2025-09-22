<?php
namespace VoltRun\AuthClient\Domain\Contracts;

use VoltRun\AuthClient\Domain\ValueObjects\VerifiedJwt;

interface JwtVerifierInterface
{
    public function verify(string $jwt, ?string $expectedType = 'access'): VerifiedJwt;
}
