<?php

namespace Shared;

use Predis\Client;

class RedisBlacklist
{
    private $redis;
    private $prefix = 'jwt_blacklist:';

    public function __construct(array $redisConfig = [])
    {
        $config = array_merge([
            'scheme' => 'tcp',
            'host'   => '127.0.0.1',
            'port'   => 6379,
        ], $redisConfig);

        $this->redis = new Client($config);
    }

    public function blacklistToken(string $jti, int $expiration): bool
    {
        $ttl = $expiration - time();

        if ($ttl <= 0) {
            return false;
        }

        $this->redis->setex($this->prefix . $jti, $ttl, '1');
        return true;
    }

    public function isBlacklisted(string $jti): bool
    {
        return (bool) $this->redis->exists($this->prefix . $jti);
    }

    public function getClient(): Client
    {
        return $this->redis;
    }

    public function testConnection(): bool
    {
        try {
            $this->redis->ping();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
