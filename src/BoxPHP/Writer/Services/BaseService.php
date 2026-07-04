<?php
/**
 * BoxPHP Writer - 服务基类
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Models\Comment;
use BoxPHP\Redis\RedisConnection;
use BoxPHP\Event\EventDispatcher;

class BaseService
{
    /**
     * @var \BoxPHP\Database\PdoConnection 数据库连接
     */
    protected $db;

    /**
     * @var \BoxPHP\Redis\RedisConnection Redis连接
     */
    protected $redis;

    /**
     * @var \BoxPHP\Event\EventDispatcher 事件分发器
     */
    protected $events;

    /**
     * BaseService 构造函数
     */
    public function __construct(
        \BoxPHP\Database\PdoConnection $db,
        ?RedisConnection $redis = null,
        ?EventDispatcher $events = null
    ) {
        $this->db = $db;
        $this->redis = $redis ?? new RedisConnection();
        $this->events = $events ?? new EventDispatcher();
    }

    /**
     * 发布缓存键
     *
     * @param int $postId 帖子ID
     * @return string 缓存键
     */
    protected function getPostCacheKey(int $postId): string
    {
        return "post:{$postId}";
    }

    /**
     * 获取用户动态缓存键
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return string 缓存键
     */
    protected function getTimelineCacheKey(int $userId, int $page, int $limit): string
    {
        return "timeline:{$userId}:{$page}:{$limit}";
    }

    /**
     * 清理帖子缓存
     *
     * @param int $postId 帖子ID
     */
    protected function clearPostCache(int $postId): void
    {
        $this->redis->del($this->getPostCacheKey($postId));
    }

    /**
     * 设置帖子缓存
     *
     * @param int $postId 帖子ID
     * @param array $data 帖子数据
     * @param int $ttl 缓存有效期
     */
    protected function setPostCache(int $postId, array $data, int $ttl = 3600): void
    {
        $key = $this->getPostCacheKey($postId);
        $this->redis->set($key, json_encode($data));
        $this->redis->expire($key, $ttl);
    }

    /**
     * 获取帖子缓存
     *
     * @param int $postId 帖子ID
     * @return array|null 帖子数据
     */
    protected function getPostCache(int $postId): ?array
    {
        $key = $this->getPostCacheKey($postId);
        $data = $this->redis->get($key);
        return $data ? json_decode($data, true) : null;
    }

    /**
     * 发布事件
     *
     * @param string $event 事件名称
     * @param array $data 事件数据
     */
    protected function emitEvent(string $event, array $data): void
    {
        $this->events->emit($event, $data);
    }
}