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

$privateKeyPath = __DIR__ . '/../shared/keys/private.pem';
$publicKeyPath = __DIR__ . '/../shared/keys/public.pem';

$redis = new RedisBlacklist();

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'];

if ($requestUri === '/login' && $requestMethod === 'POST') {
    handleLogin($privateKeyPath);
}
elseif ($requestUri === '/logout' && $requestMethod === 'POST') {
    handleLogout($publicKeyPath, $redis);
}
elseif ($requestUri === '/health' && $requestMethod === 'GET') {
    handleHealth($redis);
}
else {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
}

function handleLogin(string $privateKeyPath): void
{
    $input = json_decode(file_get_contents('php://input'), true);

    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Username and password required']);
        return;
    }

    if ($password !== 'password123') {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        return;
    }

    $payload = [
        'sub' => $username,
        'name' => ucfirst($username),
        'role' => 'user'
    ];

    try {
        $token = JWTHelper::generateToken($payload, $privateKeyPath);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'token' => $token,
            'expires_in' => 3600
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to generate token']);
    }
}

function handleLogout(string $publicKeyPath, RedisBlacklist $redis): void
{
    $headers = getallheaders();
    $token = JWTHelper::extractToken($headers);

    if (!$token) {
        http_response_code(400);
        echo json_encode(['error' => 'No token provided']);
        return;
    }

    $decoded = JWTHelper::validateToken($token, $publicKeyPath);

    if (!$decoded) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid token']);
        return;
    }

    $jti = JWTHelper::getJTI($decoded);
    $exp = JWTHelper::getExpiration($decoded);

    if ($jti && $exp) {
        $redis->blacklistToken($jti, $exp);
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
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
