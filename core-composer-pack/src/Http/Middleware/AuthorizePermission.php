<?php
namespace VoltRun\AuthClient\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VoltRun\AuthClient\Domain\Contracts\AuthorizationGatewayInterface;

final class AuthorizePermission
{
    public function __construct(private AuthorizationGatewayInterface $authz) {}

    public function handle(Request $request, Closure $next, string $permission, ?string $guard = null): Response
    {


        $user = $request->user();
        $userId = $user?->getAuthIdentifier() ?? (string)$request->attributes->get('authclient.jwt_sub');
        if (!$userId) {
            return response()->json(['message'=>'Unauthorized'], 401);
        }
        $isAdmin = (bool)($user?->is_admin ?? $payload['is_admin'] ?? false);

        if ($isAdmin) {
            return $next($request);
        }

        $payload = (array)($request->attributes->get('authclient.jwt_payload') ?? []);
        $tenantId = $user->tenant_id ?? $payload['tenant_id'] ?? $request->header('X-Tenant-Id') ?? $request->input('tenant_id');

        $guardToUse = $guard ?: (string) (config('authclient.default_guard', 'api'));
        $subject = "user:$userId";

        $ok = $this->authz->can($subject, $permission, $guardToUse, $tenantId ? (string)$tenantId : null);
        if (!$ok) {
            return response()->json(['message'=>'Forbidden'], 403);
        }

        return $next($request);
    }

}
