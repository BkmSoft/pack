<?php

namespace VoltRun\AuthClient\Support;

class JwtHelper
{
    /**
     * JWT token'ı verification olmadan decode eder (sadece payload çıkarır)
     * 
     * @param string $jwt
     * @return array
     */
    public static function decodeWithoutVerification(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }

        try {
            $payload = $parts[1];
            // Base64 URL decode
            $payload = strtr($payload, '-_', '+/');
            $payload = base64_decode($payload);
            
            if ($payload === false) {
                return [];
            }

            $decoded = json_decode($payload, true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Exception) {
            return [];
        }
    }

    /**
     * JWT token'dan user ID'yi çıkarır
     * 
     * @param string $jwt
     * @return string|null
     */
    public static function extractUserId(string $jwt): ?string
    {
        $payload = self::decodeWithoutVerification($jwt);
        return $payload['sub'] ?? null;
    }

    /**
     * JWT token'dan JTI'yi çıkarır
     * 
     * @param string $jwt
     * @return string|null
     */
    public static function extractJti(string $jwt): ?string
    {
        $payload = self::decodeWithoutVerification($jwt);
        return $payload['jti'] ?? null;
    }

    /**
     * JWT token'ın geçerli olup olmadığını kontrol eder (sadece format)
     * 
     * @param string $jwt
     * @return bool
     */
    public static function isValidFormat(string $jwt): bool
    {
        $parts = explode('.', $jwt);
        return count($parts) === 3 && !empty($parts[0]) && !empty($parts[1]) && !empty($parts[2]);
    }
}
