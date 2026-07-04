<?php

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Notification;

class NotificationService extends BaseService
{
    protected Notification $notificationModel;

    public function __construct(Notification $notificationModel)
    {
        parent::__construct($notificationModel->db);
        $this->notificationModel = $notificationModel;
    }

    public function create(int $userId, int $fromUserId, string $type, ?int $postId = null, ?string $content = null): int
    {
        return $this->notificationModel->create([
            'user_id' => $userId,
            'from_user_id' => $fromUserId,
            'type' => $type,
            'post_id' => $postId,
            'content' => $content,
        ]);
    }

    public function getByUserId(int $userId, int $page = 1, int $limit = 20): array
    {
        return $this->notificationModel->getByUserId($userId, $page, $limit);
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->notificationModel->getUnreadCount($userId);
    }

    public function markAsRead(int $id, int $userId): bool
    {
        return $this->notificationModel->markAsRead($id, $userId);
    }

    public function markAllAsRead(int $userId): bool
    {
        return $this->notificationModel->markAllAsRead($userId);
    }

    public function delete(int $id, int $userId): bool
    {
        return $this->notificationModel->deleteByUser($id, $userId);
    }

    public function notifyFollowersOnPost(int $authorId, int $postId, string $content): void
    {
        $followers = $this->notificationModel->db->fetchAll(
            "SELECT follower_id FROM follows WHERE followee_id = ?",
            [$authorId]
        );
        foreach ($followers as $follower) {
            $this->create(
                $follower['follower_id'],
                $authorId,
                'post',
                $postId,
                mb_substr($content, 0, 100)
            );
        }
    }

    public function notifyPostAuthor(int $postId, int $fromUserId, string $type): void
    {
        $post = $this->notificationModel->db->fetch(
            "SELECT user_id, content FROM posts WHERE id = ?",
            [$postId]
        );
        if ($post && $post['user_id'] != $fromUserId) {
            $this->create(
                $post['user_id'],
                $fromUserId,
                $type,
                $postId,
                mb_substr($post['content'], 0, 100)
            );
        }
    }

    public function notifyFollow(int $followeeId, int $followerId): void
    {
        $this->create(
            $followeeId,
            $followerId,
            'follow',
            null,
            'started following you'
        );
    }
}
