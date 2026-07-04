<?php

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Topic;
use BoxPHP\Writer\Models\Post;

class TopicService extends BaseService
{
    protected Topic $topicModel;
    protected Post $postModel;

    public function __construct(Topic $topicModel, Post $postModel)
    {
        parent::__construct($topicModel->db);
        $this->topicModel = $topicModel;
        $this->postModel = $postModel;
    }

    public function extractAndAttach(int $postId, string $content): void
    {
        $topicNames = Topic::extractTopics($content);
        foreach ($topicNames as $name) {
            $topicId = $this->topicModel->findOrCreate($name);
            $this->topicModel->attachToPost($postId, $topicId);
        }
    }

    public function findByTopicName(string $name): ?array
    {
        return $this->topicModel->findByName($name);
    }

    public function getTrending(int $limit = 20): array
    {
        return $this->topicModel->getTrending($limit);
    }

    public function search(string $keyword, int $limit = 20): array
    {
        return $this->topicModel->search($keyword, $limit);
    }

    public function getPosts(string $topicName, int $page = 1, int $limit = 20): array
    {
        $topic = $this->topicModel->findByName($topicName);
        if (!$topic) {
            return [];
        }
        $postIds = $this->topicModel->getPostIds((int)$topic['id'], $page, $limit);
        if (empty($postIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $fieldPlaceholders = implode(',', array_fill(0, count($postIds), '?'));
        return $this->postModel->db->fetchAll(
            "SELECT p.*, u.username, u.avatar
             FROM posts p
             JOIN users u ON p.user_id = u.id
             WHERE p.id IN ($placeholders) AND p.deleted_at IS NULL
             ORDER BY FIELD(p.id, $fieldPlaceholders)",
            array_merge($postIds, $postIds)
        );
    }

    public function follow(int $topicId, int $userId): bool
    {
        return $this->topicModel->follow($topicId, $userId);
    }

    public function unfollow(int $topicId, int $userId): bool
    {
        return $this->topicModel->unfollow($topicId, $userId);
    }

    public function isFollowing(int $topicId, int $userId): bool
    {
        return $this->topicModel->isFollowing($topicId, $userId);
    }
}
