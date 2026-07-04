<?php

namespace BoxPHP\Writer\Models;

class Topic extends BaseModel
{
    public function create(array $data): int
    {
        $data['created_at'] ??= date('Y-m-d H:i:s');
        $data['updated_at'] ??= date('Y-m-d H:i:s');
        return $this->save($data);
    }

    public function findByName(string $name): ?array
    {
        $result = $this->db->fetch(
            "SELECT * FROM topics WHERE name = ?",
            [$name]
        );
        return $result ?: null;
    }

    public function findOrCreate(string $name): int
    {
        $existing = $this->findByName($name);
        if ($existing) {
            return (int)$existing['id'];
        }
        return $this->create(['name' => $name]);
    }

    public function search(string $keyword, int $limit = 20): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM topics WHERE name LIKE ? ORDER BY posts_count DESC LIMIT ?",
            ["%{$keyword}%", $limit]
        );
    }

    public function getTrending(int $limit = 20): array
    {
        return $this->db->fetchAll(
            "SELECT t.*, 
                    (t.posts_count * 2 + t.followers_count * 3) / 
                    (TIMESTAMPDIFF(HOUR, t.created_at, NOW()) + 2) as score
             FROM topics t
             WHERE t.posts_count > 0
             ORDER BY score DESC
             LIMIT ?",
            [$limit]
        );
    }

    public function attachToPost(int $postId, int $topicId): void
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_topics WHERE post_id = ? AND topic_id = ?",
            [$postId, $topicId]
        );
        if (!$exists) {
            $this->db->execute(
                "INSERT INTO post_topics (post_id, topic_id, created_at) VALUES (?, ?, NOW())",
                [$postId, $topicId]
            );
            $this->db->execute(
                "UPDATE topics SET posts_count = posts_count + 1, updated_at = NOW() WHERE id = ?",
                [$topicId]
            );
        }
    }

    public function detachFromPost(int $postId, int $topicId): void
    {
        $this->db->execute(
            "DELETE FROM post_topics WHERE post_id = ? AND topic_id = ?",
            [$postId, $topicId]
        );
        $this->db->execute(
            "UPDATE topics SET posts_count = GREATEST(posts_count - 1, 0), updated_at = NOW() WHERE id = ?",
            [$topicId]
        );
    }

    public function getPostIds(int $topicId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $rows = $this->db->fetchAll(
            "SELECT post_id FROM post_topics WHERE topic_id = ? ORDER BY created_at DESC LIMIT ?, ?",
            [$topicId, $offset, $limit]
        );
        return array_map(fn($r) => (int)$r['post_id'], $rows);
    }

    public function follow(int $topicId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM topic_follows WHERE user_id = ? AND topic_id = ?",
            [$userId, $topicId]
        );
        if ($exists) {
            return false;
        }
        $this->db->execute(
            "INSERT INTO topic_follows (user_id, topic_id, created_at) VALUES (?, ?, NOW())",
            [$userId, $topicId]
        );
        $this->db->execute(
            "UPDATE topics SET followers_count = followers_count + 1, updated_at = NOW() WHERE id = ?",
            [$topicId]
        );
        return true;
    }

    public function unfollow(int $topicId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM topic_follows WHERE user_id = ? AND topic_id = ?",
            [$userId, $topicId]
        );
        if (!$exists) {
            return false;
        }
        $this->db->execute(
            "DELETE FROM topic_follows WHERE user_id = ? AND topic_id = ?",
            [$userId, $topicId]
        );
        $this->db->execute(
            "UPDATE topics SET followers_count = GREATEST(followers_count - 1, 0), updated_at = NOW() WHERE id = ?",
            [$topicId]
        );
        return true;
    }

    public function isFollowing(int $topicId, int $userId): bool
    {
        $result = $this->db->fetch(
            "SELECT id FROM topic_follows WHERE user_id = ? AND topic_id = ?",
            [$userId, $topicId]
        );
        return $result !== null;
    }

    public function getFollowers(int $topicId): array
    {
        return $this->db->fetchAll(
            "SELECT u.id, u.username, u.avatar FROM topic_follows tf
             JOIN users u ON tf.user_id = u.id
             WHERE tf.topic_id = ? ORDER BY tf.created_at DESC",
            [$topicId]
        );
    }

    public static function extractTopics(string $content): array
    {
        preg_match_all('/#([^#]+)#/u', $content, $matches);
        return array_map('trim', $matches[1] ?? []);
    }
}
