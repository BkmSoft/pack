<?php
namespace VoltRun\AuthClient\Domain\Contracts;

interface AuthorizationGatewayInterface
{
    public function can(string $subject, string $permission, string $guard, ?string $tenantId = null): bool;
    public function canAny(string $subject, array $permissionNames, string $guard, ?string $tenantId = null): bool;
    public function canAll(string $subject, array $permissionNames, string $guard, ?string $tenantId = null): bool;
}
