<?php

namespace Shared;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper
{
    private static $algorithm = 'RS256';
    private static $tokenTTL = 3600;

    public static function generateToken(array $payload, string $privateKeyPath): string
    {
        $privateKey = file_get_contents($privateKeyPath);

        $issuedAt = time();
        $expire = $issuedAt + self::$tokenTTL;

        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expire,
            'jti' => self::generateJTI()
        ]);

        return JWT::encode($tokenPayload, $privateKey, self::$algorithm);
    }

    public static function validateToken(string $token, string $publicKeyPath): ?object
    {
        try {
            $publicKey = file_get_contents($publicKeyPath);
            return JWT::decode($token, new Key($publicKey, self::$algorithm));
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function extractToken(array $headers): ?string
    {
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        } else {
            return null;
        }

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private static function generateJTI(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function getJTI(object $decodedToken): ?string
    {
        return $decodedToken->jti ?? null;
    }

    public static function getExpiration(object $decodedToken): ?int
    {
        return $decodedToken->exp ?? null;
    }
}
