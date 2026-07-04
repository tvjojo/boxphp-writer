<?php

namespace BoxPHP\Writer\Models;

class Post extends BaseModel
{
    public function create(array $data): int
    {
        $data['type'] ??= 'text';
        $data['images'] ??= '[]';
        if (is_array($data['images'])) {
            $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
        }
        $data['likes_count'] ??= 0;
        $data['comments_count'] ??= 0;
        $data['shares_count'] ??= 0;
        $data['published_at'] ??= date('Y-m-d H:i:s');
        $data['created_at'] ??= date('Y-m-d H:i:s');
        $data['updated_at'] ??= date('Y-m-d H:i:s');

        return $this->save($data);
    }

    public function updateById(int $id, array $data): bool
    {
        if (isset($data['images']) && is_array($data['images'])) {
            $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT p.*, u.username, u.avatar
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ? AND p.deleted_at IS NULL";
        $result = $this->db->fetch($sql, [$id]);
        if ($result && isset($result['images'])) {
            $result['images'] = json_decode($result['images'], true);
        }
        return $result ?: null;
    }

    public function getTimeline(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT p.*, u.username, u.avatar
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE (p.user_id IN (SELECT followee_id FROM follows WHERE follower_id = ?) OR p.user_id = ?)
                AND p.deleted_at IS NULL
                ORDER BY p.created_at DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$userId, $userId, $offset, $limit]);
    }

    public function getExplore(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT p.*, u.username, u.avatar,
                       (p.likes_count * 2 + p.comments_count * 3 + p.shares_count * 4) / 
                       (TIMESTAMPDIFF(HOUR, p.created_at, NOW()) + 2) as score
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.deleted_at IS NULL
                ORDER BY score DESC, p.created_at DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$offset, $limit]);
    }

    public function search(string $keyword, string $type = 'all', int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $results = ['posts' => [], 'users' => []];

        if ($type === 'all' || $type === 'posts') {
            $sql = "SELECT p.*, u.username, u.avatar
                    FROM posts p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.content LIKE ? AND p.deleted_at IS NULL
                    ORDER BY p.created_at DESC
                    LIMIT ?, ?";
            $results['posts'] = $this->db->fetchAll($sql, ["%{$keyword}%", $offset, $limit]);
        }

        if ($type === 'all' || $type === 'users') {
            $sql = "SELECT id, username, avatar, bio FROM users
                    WHERE username LIKE ? OR bio LIKE ?
                    LIMIT ?, ?";
            $results['users'] = $this->db->fetchAll($sql, ["%{$keyword}%", "%{$keyword}%", $offset, $limit]);
        }

        return $results;
    }

    public function like(int $postId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        if ($exists) {
            return false;
        }
        $this->db->execute(
            "INSERT INTO post_likes (post_id, user_id, created_at) VALUES (?, ?, NOW())",
            [$postId, $userId]
        );
        $this->db->execute(
            "UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?",
            [$postId]
        );
        return true;
    }

    public function unlike(int $postId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        if (!$exists) {
            return false;
        }
        $this->db->execute(
            "DELETE FROM post_likes WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        $this->db->execute(
            "UPDATE posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?",
            [$postId]
        );
        return true;
    }

    public function collect(int $postId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_collects WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        if ($exists) {
            return false;
        }
        $this->db->execute(
            "INSERT INTO post_collects (post_id, user_id, created_at) VALUES (?, ?, NOW())",
            [$postId, $userId]
        );
        return true;
    }

    public function uncollect(int $postId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_collects WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        if (!$exists) {
            return false;
        }
        $this->db->execute(
            "DELETE FROM post_collects WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        return true;
    }

    public function share(int $postId, int $userId): bool
    {
        $exists = $this->db->fetch(
            "SELECT id FROM post_shares WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        if ($exists) {
            return false;
        }
        $this->db->execute(
            "INSERT INTO post_shares (post_id, user_id, created_at) VALUES (?, ?, NOW())",
            [$postId, $userId]
        );
        $this->db->execute(
            "UPDATE posts SET shares_count = shares_count + 1 WHERE id = ?",
            [$postId]
        );
        return true;
    }

    public function hasShared(int $postId, int $userId): bool
    {
        $result = $this->db->fetch(
            "SELECT id FROM post_shares WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        return $result !== null;
    }

    public function getSharedPost(int $postId): ?array
    {
        return $this->findById($postId);
    }

    public function softDelete(int $id, int $userId): bool
    {
        $post = $this->findById($id);
        if (!$post || $post['user_id'] != $userId) {
            return false;
        }
        $sql = "UPDATE posts SET deleted_at = NOW() WHERE id = ? AND user_id = ?";
        return $this->db->execute($sql, [$id, $userId]);
    }
}
