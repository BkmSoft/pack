<?php
namespace VoltRun\AuthClient\Domain\Contracts;

interface TokenStoreInterface
{
    public function isValid(string $jti): bool;
}
