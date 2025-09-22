<?php
namespace VoltRun\AuthClient\Domain\Contracts;

interface DataHasherInterface
{
    public function hashDeterministic(string $value): string;
}
