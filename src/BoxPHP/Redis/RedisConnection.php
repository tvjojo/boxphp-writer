<?php

namespace BoxPHP\Redis;

class RedisConnection
{
    private array $storage = [];

    public function get(string $key): mixed
    {
        return $this->storage[$key] ?? null;
    }

    public function set(string $key, mixed $value): bool
    {
        $this->storage[$key] = $value;
        return true;
    }

    public function del(string $key): bool
    {
        unset($this->storage[$key]);
        return true;
    }

    public function expire(string $key, int $ttl): bool
    {
        return isset($this->storage[$key]);
    }

    public function exists(string $key): bool
    {
        return isset($this->storage[$key]);
    }
}
