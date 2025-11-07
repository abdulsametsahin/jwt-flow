<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Shared\JWTHelper;
use Shared\RedisBlacklist;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$publicKeyPath = __DIR__ . '/../shared/keys/public.pem';

$redis = new RedisBlacklist();

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'];

if ($requestUri === '/protected' && $requestMethod === 'GET') {
    handleProtected($publicKeyPath, $redis);
}
elseif ($requestUri === '/user' && $requestMethod === 'GET') {
    handleUser($publicKeyPath, $redis);
}
elseif ($requestUri === '/health' && $requestMethod === 'GET') {
    handleHealth($redis);
}
else {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
}

function handleProtected(string $publicKeyPath, RedisBlacklist $redis): void
{
    $decoded = authenticateRequest($publicKeyPath, $redis);

    if (!$decoded) {
        return;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'This is a protected resource',
        'data' => [
            'timestamp' => time(),
            'user' => $decoded->sub ?? 'unknown'
        ]
    ]);
}

function handleUser(string $publicKeyPath, RedisBlacklist $redis): void
{
    $decoded = authenticateRequest($publicKeyPath, $redis);

    if (!$decoded) {
        return;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'user' => [
            'username' => $decoded->sub ?? null,
            'name' => $decoded->name ?? null,
            'role' => $decoded->role ?? null,
            'issued_at' => $decoded->iat ?? null,
            'expires_at' => $decoded->exp ?? null
        ]
    ]);
}

function handleHealth(RedisBlacklist $redis): void
{
    $redisOk = $redis->testConnection();

    http_response_code($redisOk ? 200 : 503);
    echo json_encode([
        'status' => $redisOk ? 'healthy' : 'unhealthy',
        'services' => [
            'redis' => $redisOk ? 'connected' : 'disconnected'
        ]
    ]);
}

function authenticateRequest(string $publicKeyPath, RedisBlacklist $redis): ?object
{
    $headers = getallheaders();
    $token = JWTHelper::extractToken($headers);

    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'No token provided']);
        return null;
    }

    $decoded = JWTHelper::validateToken($token, $publicKeyPath);

    if (!$decoded) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        return null;
    }

    $jti = JWTHelper::getJTI($decoded);

    if ($jti && $redis->isBlacklisted($jti)) {
        http_response_code(401);
        echo json_encode(['error' => 'Token has been revoked']);
        return null;
    }

    return $decoded;
}
