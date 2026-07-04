<?php

namespace BoxPHP\Writer\Models;

class Comment extends BaseModel
{
    public function create(array $data): int
    {
        $data['created_at'] ??= date('Y-m-d H:i:s');
        $data['updated_at'] ??= date('Y-m-d H:i:s');

        $commentId = $this->save($data);

        $this->db->execute(
            "UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?",
            [$data['post_id']]
        );

        return $commentId;
    }

    public function getByPostId(int $postId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT c.*, u.username, u.avatar
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.post_id = ?
                ORDER BY c.created_at DESC
                LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$postId, $offset, $limit]);
    }

    public function deleteById(int $id, int $userId): bool
    {
        $comment = $this->db->fetch(
            "SELECT * FROM comments WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        if (!$comment) {
            return false;
        }
        $this->db->execute("DELETE FROM comments WHERE id = ?", [$id]);
        $this->db->execute(
            "UPDATE posts SET comments_count = GREATEST(comments_count - 1, 0) WHERE id = ?",
            [$comment['post_id']]
        );
        return true;
    }
}
