<?php
namespace VoltRun\AuthClient\Domain\Contracts;

interface CryptoInterface
{
    public function encrypt(string $plaintext, ?string $aad = null): string;
    public function decrypt(string $ciphertext, ?string $aad = null): string;
}
