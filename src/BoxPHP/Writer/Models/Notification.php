<?php

namespace BoxPHP\Writer\Models;

class Notification extends BaseModel
{
    public function create(array $data): int
    {
        $data['is_read'] ??= 0;
        $data['created_at'] ??= date('Y-m-d H:i:s');
        return $this->save($data);
    }

    public function getByUserId(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT n.*, u.username as from_username, u.avatar as from_avatar
                FROM notifications n
                LEFT JOIN users u ON n.from_user_id = u.id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$userId, $offset, $limit]);
    }

    public function getUnreadCount(int $userId): int
    {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
        return $result ? (int)$result['count'] : 0;
    }

    public function markAsRead(int $id, int $userId): bool
    {
        return $this->db->execute(
            "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
    }

    public function markAllAsRead(int $userId): bool
    {
        return $this->db->execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
    }

    public function deleteByUser(int $id, int $userId): bool
    {
        return $this->db->execute(
            "DELETE FROM notifications WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
    }
}
