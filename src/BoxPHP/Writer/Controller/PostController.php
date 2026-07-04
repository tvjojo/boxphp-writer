<?php
/**
 * BoxPHP Writer - 帖子控制器
 *
 * @package BoxPHP\Writer\Controller
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Controller;

use BoxPHP\Writer\Services\PostService;

class PostController extends BaseController
{
    /**
     * @var \BoxPHP\Writer\Services\PostService 帖子服务
     */
    protected PostService $postService;

    /**
     * PostController 构造函数
     */
    public function __construct(PostService $postService)
    {
        parent::__construct($postService->response);
        $this->postService = $postService;
    }

    /**
     * 获取帖子
     *
     * @param int $id 帖子ID
     * @return array 帖子信息
     */
    public function getPost(int $id): array
    {
        $post = $this->postService->findById($id);
        if ($post) {
            return $this->response->json($post);
        } else {
            return $this->response->json(['error' => '帖子不存在'], 404);
        }
    }

    /**
     * 创建帖子
     *
     * @param array $data 帖子数据
     * @return array 创建结果
     */
    public function createPost(array $data): array
    {
        $postId = $this->postService->create($data);
        return $this->response->json(['id' => $postId], 201);
    }

    /**
     * 更新帖子
     *
     * @param int $id 帖子ID
     * @param array $data 帖子数据
     * @param int $userId 用户ID
     * @return array 更新结果
     */
    public function updatePost(int $id, array $data, int $userId): array
    {
        $post = $this->postService->findById($id);
        if (!$post) {
            return $this->response->json(['error' => '帖子不存在'], 404);
        }

        if ($post['user_id'] !== $userId) {
            return $this->response->json(['error' => '没有权限'], 403);
        }

        $result = $this->postService->updatePost($id, $data);
        if ($result) {
            return $this->response->json(['success' => true]);
        }
        return $this->response->json(['error' => '更新失败'], 400);
    }

    /**
     * 删除帖子
     *
     * @param int $id 帖子ID
     * @param int $userId 用户ID
     * @return array 删除结果
     */
    public function deletePost(int $id, int $userId): array
    {
        $post = $this->postService->findById($id);
        if (!$post) {
            return $this->response->json(['error' => '帖子不存在'], 404);
        }

        if ($post['user_id'] !== $userId) {
            return $this->response->json(['error' => '没有权限'], 403);
        }

        return $this->response->json(['success' => true]);
    }

    /**
     * 转发帖子
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @param string|null $comment 转发评论
     * @return array 转发结果
     */
    public function sharePost(int $postId, int $userId, ?string $comment = null): array
    {
        $post = $this->postService->findById($postId);
        if (!$post) {
            return $this->response->json(['error' => '帖子不存在'], 404);
        }

        if ($this->postService->hasShared($postId, $userId)) {
            return $this->response->json(['error' => '已经转发过了'], 400);
        }

        $newPostId = $this->postService->share($postId, $userId, $comment);
        if ($newPostId) {
            return $this->response->json(['id' => $newPostId], 201);
        }
        return $this->response->json(['error' => '转发失败'], 400);
    }

    /**
     * 获取探索帖子
     *
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 探索帖子
     */
    public function getExplore(int $page = 1, int $limit = 20): array
    {
        $posts = $this->postService->getExplore($page, $limit);
        return $this->response->json($posts);
    }

    /**
     * 获取用户动态
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 动态
     */
    public function getTimeline(int $userId, int $page = 1, int $limit = 20): array
    {
        $timeline = $this->postService->getTimeline($userId, $page, $limit);
        return $this->response->json($timeline);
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
    public function searchPosts(string $keyword, string $type = 'all', int $page = 1, int $limit = 20): array
    {
        $results = $this->postService->search($keyword, $type, $page, $limit);
        return $this->response->json($results);
    }

    /**
     * 点赞帖子
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array 点赞结果
     */
    public function likePost(int $postId, int $userId): array
    {
        $result = $this->postService->like($postId, $userId);
        if ($result) {
            return $this->response->json(['success' => true], 201);
        } else {
            return $this->response->json(['error' => '已经点过赞了'], 400);
        }
    }

    /**
     * 取消点赞
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array 取消点赞结果
     */
    public function unlikePost(int $postId, int $userId): array
    {
        $result = $this->postService->unlike($postId, $userId);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '没有点过赞'], 400);
        }
    }

    /**
     * 收藏帖子
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array 收藏结果
     */
    public function collectPost(int $postId, int $userId): array
    {
        $result = $this->postService->collect($postId, $userId);
        if ($result) {
            return $this->response->json(['success' => true], 201);
        } else {
            return $this->response->json(['error' => '已经收藏过了'], 400);
        }
    }

    /**
     * 取消收藏
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array 取消收藏结果
     */
    public function uncollectPost(int $postId, int $userId): array
    {
        $result = $this->postService->uncollect($postId, $userId);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '没有收藏'], 400);
        }
    }
}
