<?php
/**
 * BoxPHP Writer - 帖子服务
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

class PostService extends BaseService
{
    /**
     * @var \BoxPHP\Writer\Models\Post 帖子模型
     */
    protected Post $postModel;

    /**
     * @var \BoxPHP\Writer\Models\User 用户模型
     */
    protected User $userModel;

    /**
     * @var \BoxPHP\Writer\Models\Follow 关注模型
     */
    protected Follow $followModel;

    /**
     * PostService 构造函数
     */
    public function __construct(Post $postModel, User $userModel, Follow $followModel)
    {
        parent::__construct(
            $postModel->db,
            $postModel->redis ?? null,
            $postModel->events ?? null
        );
        $this->postModel = $postModel;
        $this->userModel = $userModel;
        $this->followModel = $followModel;
    }

    /**
     * 创建帖子
     *
     * @param array $data 帖子数据
     * @return int 帖子ID
     */
    public function create(array $data): int
    {
        $postId = $this->postModel->create($data);
        $this->emitEvent('post.created', ['post_id' => $postId, 'data' => $data]);
        $this->clearPostCache($postId);
        return $postId;
    }

    /**
     * 根据ID查找帖子
     *
     * @param int $id 帖子ID
     * @return array|null 帖子数据
     */
    public function findById(int $id): ?array
    {
        // 尝试从缓存获取
        $cached = $this->getPostCache($id);
        if ($cached) {
            return $cached;
        }

        $post = $this->postModel->findById($id);
        if ($post) {
            // 设置缓存
            $this->setPostCache($id, $post);
        }
        return $post;
    }

    /**
     * 获取探索帖子
     *
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 探索帖子列表
     */
    public function getExplore(int $page = 1, int $limit = 20): array
    {
        $cacheKey = $this->getExploreCacheKey($page, $limit);
        $cached = $this->redis->get($cacheKey);
        if ($cached) {
            return json_decode($cached, true);
        }

        $posts = $this->postModel->getExplore($page, $limit);
        $this->redis->set($cacheKey, json_encode($posts));
        $this->redis->expire($cacheKey, 300); // 5分钟
        return $posts;
    }

    /**
     * 获取用户动态
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 动态列表
     */
    public function getTimeline(int $userId, int $page = 1, int $limit = 20): array
    {
        $cacheKey = $this->getTimelineCacheKey($userId, $page, $limit);
        $cached = $this->redis->get($cacheKey);
        if ($cached) {
            return json_decode($cached, true);
        }

        $timeline = $this->postModel->getTimeline($userId, $page, $limit);
        $this->redis->set($cacheKey, json_encode($timeline));
        $this->redis->expire($cacheKey, 300); // 5分钟
        return $timeline;
    }

    /**
     * 搜索帖子
     *
     * @param string $keyword 关键词
     * @param string $type 类型：all, users, posts
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 搜索结果
     */
    public function search(string $keyword, string $type = 'all', int $page = 1, int $limit = 20): array
    {
        return $this->postModel->search($keyword, $type, $page, $limit);
    }

    /**
     * 点赞帖子
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool 是否成功
     */
    public function like(int $postId, int $userId): bool
    {
        $result = $this->postModel->like($postId, $userId);
        if ($result) {
            $this->clearPostCache($postId);
            $this->emitEvent('post.liked', ['post_id' => $postId, 'user_id' => $userId]);
        }
        return $result;
    }

    /**
     * 取消点赞
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool 是否成功
     */
    public function unlike(int $postId, int $userId): bool
    {
        $result = $this->postModel->unlike($postId, $userId);
        if ($result) {
            $this->clearPostCache($postId);
            $this->emitEvent('post.unliked', ['post_id' => $postId, 'user_id' => $userId]);
        }
        return $result;
    }

    /**
     * 收藏帖子
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool 是否成功
     */
    public function collect(int $postId, int $userId): bool
    {
        $result = $this->postModel->collect($postId, $userId);
        if ($result) {
            $this->clearPostCache($postId);
            $this->emitEvent('post.collected', ['post_id' => $postId, 'user_id' => $userId]);
        }
        return $result;
    }

    /**
     * 取消收藏
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool 是否成功
     */
    public function uncollect(int $postId, int $userId): bool
    {
        $result = $this->postModel->uncollect($postId, $userId);
        if ($result) {
            $this->clearPostCache($postId);
            $this->emitEvent('post.uncollected', ['post_id' => $postId, 'user_id' => $userId]);
        }
        return $result;
    }

    /**
     * 获取探索缓存键
     *
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return string 缓存键
     */
    private function getExploreCacheKey(int $page, int $limit): string
    {
        return "explore:{$page}:{$limit}";
    }

    /**
     * 获取用户动态缓存键
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return string 缓存键
     */
    private function getTimelineCacheKey(int $userId, int $page, int $limit): string
    {
        return "timeline:{$userId}:{$page}:{$limit}";
    }
}