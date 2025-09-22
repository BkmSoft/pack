<?php

namespace VoltRun\AuthClient\Support;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ServiceJwtHelper
{
    /**
     * Service-to-service JWT token oluşturur
     *
     * @param string $serviceName
     * @param array $payload
     * @return string
     */
    public static function generateServiceToken(string $serviceName, array $payload = []): string
    {
        $config = config('authclient.authorization.service_jwt');

        if (!$config['enabled'] || !$config['secret']) {
            throw new \Exception('Service JWT is not configured');
        }

        $now = time();

        $tokenPayload = array_merge([
            'iss' => $config['iss'], // Service issuer
            'aud' => $config['aud'], // Audience
            'sub' => $serviceName,   // Service name
            'iat' => $now,          // Issued at
            'exp' => $now + 300,    // Expires in 5 minutes
            'typ' => 'service',     // Token type
            'jti' => uniqid('svc_', true), // Unique token ID
        ], $payload);

        return JWT::encode($tokenPayload, $config['secret'], 'HS256');
    }

    /**
     * Service JWT token'ı doğrular
     *
     * @param string $token
     * @return array
     */
    public static function verifyServiceToken(string $token): array
    {
        $config = config('authclient.authorization.service_jwt');

        if (!$config['enabled'] || !$config['secret']) {
            throw new \Exception('Service JWT is not configured');
        }

        try {
            $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            throw new \Exception('Invalid service token: ' . $e->getMessage());
        }
    }
}

