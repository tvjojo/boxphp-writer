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

class EventHandler
{
    /**
     * 处理帖子创建事件
     *
     * @param array $event 事件数据
     */
    public function handlePostCreated(array $event): void
    {
        $postId = $event['post_id'];
        $data = $event['data'];

        // 发送通知给关注者
        $this->notifyFollowers($postId, $data);

        // 更新用户统计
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

        // 发送通知给帖子作者
        $this->notifyPostAuthor($postId, $userId, 'liked');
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

        // 发送通知给帖子作者
        $this->notifyPostAuthor($postId, $userId, 'collected');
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

        // 发送欢迎关注通知
        $this->notifyWelcome($followerId, $followeeId);
    }

    /**
     * 发送关注者通知
     *
     * @param int $postId 帖子ID
     * @param array $data 帖子数据
     */
    private function notifyFollowers(int $postId, array $data): void
    {
        // 获取帖子作者
        $authorId = $data['user_id'];

        // 获取关注者列表
        // 这里应该调用关注服务
        // $followers = $this->followService->getFollowers($authorId);

        // 发送通知给每个关注者
        // foreach ($followers as $follower) {
        //     $this->sendNotification($follower['id'], 'post', $postId, 'Your friend published a new post');
        // }
    }

    /**
     * 发送帖子作者通知
     *
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @param string $action 动作
     */
    private function notifyPostAuthor(int $postId, int $userId, string $action): void
    {
        // 获取帖子作者
        // $post = $this->postService->findById($postId);
        // if ($post) {
        //     $this->sendNotification($post['user_id'], 'post', $postId, "Someone {$action} your post");
        // }
    }

    /**
     * 发送欢迎关注通知
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     */
    private function notifyWelcome(int $followerId, int $followeeId): void
    {
        // 发送欢迎关注通知给被关注者
        // $this->sendNotification($followeeId, 'system', 0, "You have a new follower");
    }

    /**
     * 发送通知
     *
     * @param int $userId 用户ID
     * @param string $type 通知类型
     * @param int $relatedId 相关ID
     * @param string $message 消息
     */
    private function sendNotification(int $userId, string $type, int $relatedId, string $message): void
    {
        // 这里应该实现通知发送逻辑
        // 可以发送WebSocket通知、邮件通知、数据库存储等
    }

    /**
     * 更新用户统计
     *
     * @param int $userId 用户ID
     */
    private function updateUserStats(int $userId): void
    {
        // 更新用户发帖数
        // $sql = "UPDATE users SET posts_count = posts_count + 1 WHERE id = ?";
        // $this->db->execute($sql, [$userId]);
    }
}