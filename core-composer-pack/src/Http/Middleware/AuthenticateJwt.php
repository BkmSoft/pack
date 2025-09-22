<?php
namespace VoltRun\AuthClient\Http\Middleware;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VoltRun\AuthClient\Domain\Contracts\{JwtVerifierInterface, TokenStoreInterface};
use VoltRun\AuthClient\Exceptions\{TokenMissingException, TokenRevokedException};

final class AuthenticateJwt
{
    public function __construct(
        private readonly JwtVerifierInterface $verifier,
        private readonly TokenStoreInterface  $tokenStore,
    ) {}


    public function handle(Request $request, Closure $next, ?string $expectedType = 'access', string $guard = 'api'): Response
    {
        $auth = $request->headers->get('Authorization', '');
        if (!str_starts_with($auth, 'Bearer ')) {
            throw new TokenMissingException('Missing Bearer token');
        }
        $jwt = trim(substr($auth, 7));


        $verified = $this->verifier->verify($jwt, $expectedType);

        if (!$this->tokenStore->isValid($verified->jti)) {
            throw new TokenRevokedException('Token revoked or not whitelisted');
        }

        $cfg   = config('authclient', []);
        $attrs = $cfg['request_attributes'] ?? [];

        $payloadKey = $attrs['jwt_payload'] ?? 'authclient.jwt_payload';
        $jtiKey     = $attrs['jwt_jti']     ?? 'authclient.jwt_jti';
        $subKey     = $attrs['jwt_sub']     ?? 'authclient.jwt_sub';

        $request->attributes->set($payloadKey, $verified->claims);
        $request->attributes->set($jtiKey,     $verified->jti);
        $request->attributes->set($subKey,     $verified->sub);


        $claims = $verified->claims;

        $principalData = [
            'id'    => $verified->sub,
            'email' => $claims['email'] ?? null,
            'name'  => $claims['name']  ?? null,
            "is_admin" => $claims['is_admin'] ?? false,

            'team_id'   => $claims['team_id']   ?? null,
            'tenant_id' => $claims['tenant_id'] ?? null,
            'jti'       => $verified->jti,
        ];

        $principal = new GenericUser($principalData);

        Auth::shouldUse($guard);
        Auth::setUser($principal);

        $request->setUserResolver(fn () => $principal);

        return $next($request);
    }
}
