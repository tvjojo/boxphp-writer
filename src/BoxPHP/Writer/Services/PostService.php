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
use BoxPHP\Writer\Models\Topic;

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
     * @var \BoxPHP\Writer\Models\Topic|null 话题模型
     */
    protected ?Topic $topicModel = null;

    /**
     * PostService 构造函数
     */
    public function __construct(Post $postModel, User $userModel, Follow $followModel, ?Topic $topicModel = null)
    {
        parent::__construct(
            $postModel->db,
            $postModel->redis ?? null,
            $postModel->events ?? null
        );
        $this->postModel = $postModel;
        $this->userModel = $userModel;
        $this->followModel = $followModel;
        $this->topicModel = $topicModel;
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
        if ($this->topicModel && !empty($data['content'])) {
            $topicNames = Topic::extractTopics($data['content']);
            foreach ($topicNames as $name) {
                $topicId = $this->topicModel->findOrCreate($name);
                $this->topicModel->attachToPost($postId, $topicId);
            }
        }
        $this->emitEvent('post.created', ['post_id' => $postId, 'data' => $data]);
        $this->clearPostCache($postId);
        return $postId;
    }

    /**
     * 更新帖子
     *
     * @param int $id 帖子ID
     * @param array $data 帖子数据
     * @return bool 是否成功
     */
    public function updatePost(int $id, array $data): bool
    {
        $allowedFields = ['content', 'type', 'images'];
        $updateData = array_intersect_key($data, array_flip($allowedFields));
        if (empty($updateData)) {
            return false;
        }
        $result = $this->postModel->updateById($id, $updateData);
        if ($result && $this->topicModel && isset($data['content'])) {
            $oldPost = $this->postModel->findById($id);
            if ($oldPost && $oldPost['content'] !== $data['content']) {
                $oldTopics = Topic::extractTopics($oldPost['content']);
                foreach ($oldTopics as $name) {
                    $topic = $this->topicModel->findByName($name);
                    if ($topic) {
                        $this->topicModel->detachFromPost($id, (int)$topic['id']);
                    }
                }
                $newTopics = Topic::extractTopics($data['content']);
                foreach ($newTopics as $name) {
                    $topicId = $this->topicModel->findOrCreate($name);
                    $this->topicModel->attachToPost($id, $topicId);
                }
            }
        }
        if ($result) {
            $this->clearPostCache($id);
        }
        return $result;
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
            $this->setPostCache($id, $post);
        }
        return $post;
    }

    /**
     * 转发帖子
     *
     * @param int $postId 原始帖子ID
     * @param int $userId 转发用户ID
     * @param string|null $comment 转发评论
     * @return int|false 新帖子ID或false
     */
    public function share(int $postId, int $userId, ?string $comment = null)
    {
        $original = $this->postModel->findById($postId);
        if (!$original) {
            return false;
        }

        $shareResult = $this->postModel->share($postId, $userId);
        if (!$shareResult) {
            return false;
        }

        $content = $comment ?: '转发动态';
        $newPostId = $this->postModel->create([
            'user_id' => $userId,
            'content' => $content,
            'type' => $original['type'],
            'shared_post_id' => $postId,
        ]);

        $this->clearPostCache($postId);
        $this->clearPostCache($newPostId);
        $this->emitEvent('post.created', ['post_id' => $newPostId, 'data' => ['user_id' => $userId, 'content' => $content]]);

        return $newPostId;
    }

    /**
     * 检查用户是否已转发
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool
     */
    public function hasShared(int $postId, int $userId): bool
    {
        return $this->postModel->hasShared($postId, $userId);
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
        $this->redis->expire($cacheKey, 300);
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
        $this->redis->expire($cacheKey, 300);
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
    protected function getExploreCacheKey(int $page, int $limit): string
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
    protected function getTimelineCacheKey(int $userId, int $page, int $limit): string
    {
        return "timeline:{$userId}:{$page}:{$limit}";
    }
}
