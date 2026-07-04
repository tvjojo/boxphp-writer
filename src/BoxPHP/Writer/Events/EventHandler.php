<?php
/**
 * BoxPHP Writer - 事件处理器
 *
 * @package BoxPHP\Writer\Events
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Events;

use BoxPHP\Writer\Services\NotificationService;

class EventHandler
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * 处理帖子创建事件
     *
     * @param array $event 事件数据
     */
    public function handlePostCreated(array $event): void
    {
        $postId = $event['post_id'];
        $data = $event['data'];

        $this->notifyFollowers($postId, $data);
        $this->updateUserStats($data['user_id']);
    }

    /**
     * 处理帖子点赞事件
     *
     * @param array $event 事件数据
     */
    public function handlePostLiked(array $event): void
    {
        $postId = $event['post_id'];
        $userId = $event['user_id'];
        $this->notifyPostAuthor($postId, $userId, 'like');
    }

    /**
     * 处理帖子收藏事件
     *
     * @param array $event 事件数据
     */
    public function handlePostCollected(array $event): void
    {
        $postId = $event['post_id'];
        $userId = $event['user_id'];
        $this->notifyPostAuthor($postId, $userId, 'collect');
    }

    /**
     * 处理用户关注事件
     *
     * @param array $event 事件数据
     */
    public function handleUserFollow(array $event): void
    {
        $followerId = $event['follower_id'];
        $followeeId = $event['followee_id'];
        $this->notificationService->notifyFollow($followeeId, $followerId);
    }

    private function notifyFollowers(int $postId, array $data): void
    {
        $authorId = $data['user_id'];
        $content = $data['content'] ?? '';
        $this->notificationService->notifyFollowersOnPost($authorId, $postId, $content);
    }

    private function notifyPostAuthor(int $postId, int $userId, string $action): void
    {
        $type = $action === 'like' ? 'like' : ($action === 'collect' ? 'system' : 'like');
        $this->notificationService->notifyPostAuthor($postId, $userId, $type);
    }

    private function updateUserStats(int $userId): void
    {
        $this->notificationService->db->execute(
            "UPDATE users SET updated_at = NOW() WHERE id = ?",
            [$userId]
        );
    }
}
