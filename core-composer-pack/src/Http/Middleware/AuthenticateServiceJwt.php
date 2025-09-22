<?php

namespace VoltRun\AuthClient\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use VoltRun\AuthClient\Support\ServiceJwtHelper;
use VoltRun\AuthClient\Exceptions\InvalidTokenException;
use VoltRun\AuthClient\Exceptions\TokenMissingException;

class AuthenticateServiceJwt
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $this->extractToken($request);

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Service token required',
                'code' => 'SERVICE_TOKEN_MISSING'
            ], 401);
        }

        try {
            $payload = ServiceJwtHelper::verifyServiceToken($token);
            
            // Token'ı request'e ekle
            $request->attributes->set('service_jwt_payload', $payload);
            $request->attributes->set('service_jwt_sub', $payload['sub'] ?? null);
            $request->attributes->set('service_jwt_iss', $payload['iss'] ?? null);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid service token: ' . $e->getMessage(),
                'code' => 'SERVICE_TOKEN_INVALID'
            ], 401);
        }

        return $next($request);
    }

    /**
     * Extract token from Authorization header
     */
    private function extractToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');
        
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        return substr($authHeader, 7); // Remove 'Bearer ' prefix
    }
}

