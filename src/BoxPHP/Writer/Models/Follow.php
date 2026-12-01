<?php

namespace BoxPHP\Writer\Models;

class Follow extends BaseModel
{
    public function create(int $followerId, int $followeeId): bool
    {
        if ($followerId === $followeeId) {
            return false;
        }
        $exists = $this->db->fetch(
            "SELECT id FROM follows WHERE follower_id = ? AND followee_id = ?",
            [$followerId, $followeeId]
        );
        if ($exists) {
            return false;
        }
        $sql = "INSERT INTO follows (follower_id, followee_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())";
        return $this->db->execute($sql, [$followerId, $followeeId]);
    }

    public function unfollow(int $followerId, int $followeeId): bool
    {
        $sql = "DELETE FROM follows WHERE follower_id = ? AND followee_id = ?";
        return $this->db->execute($sql, [$followerId, $followeeId]);
    }

    public function isFollowing(int $followerId, int $followeeId): bool
    {
        $result = $this->db->fetch(
            "SELECT id FROM follows WHERE follower_id = ? AND followee_id = ?",
            [$followerId, $followeeId]
        );
        return $result !== null;
    }

    public function getFollowers(int $userId): array
    {
        $sql = "SELECT u.id, u.username, u.avatar, u.bio, f.created_at as followed_at
                FROM follows f
                JOIN users u ON u.id = f.follower_id
                WHERE f.followee_id = ?
                ORDER BY f.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    public function getFollowing(int $userId): array
    {
        $sql = "SELECT u.id, u.username, u.avatar, u.bio, f.created_at as followed_at
                FROM follows f
                JOIN users u ON u.id = f.followee_id
                WHERE f.follower_id = ?
                ORDER BY f.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    public function getFollowersPaginated(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT follower_id, created_at FROM follows
                WHERE followee_id = ?
                ORDER BY created_at DESC, id DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$userId, $offset, $limit]);
    }

    public function getFollowingPaginated(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT followee_id, created_at FROM follows
                WHERE follower_id = ?
                ORDER BY created_at DESC, id DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$userId, $offset, $limit]);
    }

    public function countFollowers(int $userId): int
    {
        return (int)($this->db->fetch(
            "SELECT COUNT(*) as cnt FROM follows WHERE followee_id = ?",
            [$userId]
        )['cnt'] ?? 0);
    }

    public function countFollowing(int $userId): int
    {
        return (int)($this->db->fetch(
            "SELECT COUNT(*) as cnt FROM follows WHERE follower_id = ?",
            [$userId]
        )['cnt'] ?? 0);
    }
}
