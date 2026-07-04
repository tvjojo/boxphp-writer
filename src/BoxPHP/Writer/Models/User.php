<?php
/**
 * BoxPHP Writer - 用户模型
 *
 * @package BoxPHP\Writer\Models
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Models;

class User extends BaseModel
{
    /**
     * 创建用户
     *
     * @param array $data 用户数据
     * @return int 用户ID
     */
    public function create(array $data): int
    {
        // 设置默认数据
        $data['status'] = 'active';
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        return $this->save($data);
    }

    /**
     * 根据ID查找用户
     *
     * @param int $id 用户ID
     * @return array|null 用户数据
     */
    public function findById(int $id): ?array
    {
        return $this->find($id);
    }

    /**
     * 根据用户名查找用户
     *
     * @param string $username 用户名
     * @return array|null 用户数据
     */
    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM users WHERE username = ?";
        $result = $this->db->fetch($sql, [$username]);
        return $result ?: null;
    }

    /**
     * 根据邮箱查找用户
     *
     * @param string $email 邮箱
     * @return array|null 用户数据
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM users WHERE email = ?";
        $result = $this->db->fetch($sql, [$email]);
        return $result ?: null;
    }

    /**
     * 获取用户关注列表
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注列表
     */
    public function getFollowing(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "
            SELECT u.id, u.username, u.avatar, u.bio, f.created_at
            FROM users u
            JOIN follows f ON u.id = f.followee_id
            WHERE f.follower_id = ?
            ORDER BY f.created_at DESC
            LIMIT ?, ?
        ";
        return $this->db->fetchAll($sql, [$userId, $offset, $limit]);
    }

    /**
     * 获取用户粉丝列表
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 粉丝列表
     */
    public function getFollowers(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "
            SELECT u.id, u.username, u.avatar, u.bio, f.created_at
            FROM users u
            JOIN follows f ON u.id = f.follower_id
            WHERE f.followee_id = ?
            ORDER BY f.created_at DESC
            LIMIT ?, ?
        ";
        return $this->db->fetchAll($sql, [$userId, $offset, $limit]);
    }

    /**
     * 获取用户发布的动态
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 动态列表
     */
    public function getTimeline(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "
            SELECT p.id, p.user_id, p.content, p.type, p.created_at, p.updated_at,
                   u.username, u.avatar,
                   COUNT(DISTINCT c.id) as comments_count,
                   COUNT(DISTINCT pl.id) as likes_count,
                   COUNT(DISTINCT pc.id) as collects_count,
                   CASE
                       WHEN f.follower_id IS NOT NULL THEN 1
                       ELSE 0
                   END as is_following
            FROM posts p
            JOIN users u ON p.user_id = u.id
            LEFT JOIN comments c ON p.id = c.post_id
            LEFT JOIN post_likes pl ON p.id = pl.post_id
            LEFT JOIN post_collects pc ON p.id = pc.post_id
            LEFT JOIN follows f ON u.id = f.followee_id AND f.follower_id = ?
            WHERE p.user_id IN (
                SELECT followee_id FROM follows WHERE follower_id = ?
                UNION
                SELECT ? as user_id
            )
            GROUP BY p.id, u.id
            ORDER BY p.created_at DESC
            LIMIT ?, ?
        ";
        return $this->db->fetchAll($sql, [$userId, $userId, $userId, $offset, $limit]);
    }

    /**
     * 更新密码
     *
     * @param int $id 用户ID
     * @param string $newPasswordHash 新密码哈希
     * @return bool 是否成功
     */
    public function updatePassword(int $id, string $newPasswordHash): bool
    {
        return $this->db->execute(
            "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?",
            [$newPasswordHash, $id]
        );
    }
}
