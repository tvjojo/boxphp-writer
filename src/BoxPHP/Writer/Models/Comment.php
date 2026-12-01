<?php

namespace BoxPHP\Writer\Models;

class Comment extends BaseModel
{
    public function create(array $data): int
    {
        $data['parent_id'] ??= null;
        $data['created_at'] ??= date('Y-m-d H:i:s');
        $data['updated_at'] ??= date('Y-m-d H:i:s');

        $commentId = $this->save($data);

        $this->db->execute(
            "UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?",
            [$data['post_id']]
        );

        return $commentId;
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetch("SELECT * FROM comments WHERE id = ?", [$id]) ?: null;
    }

    public function getThread(int $postId, int $page = 1, int $limit = 20, int $replyLimit = 10): array
    {
        $offset = ($page - 1) * $limit;
        $roots = $this->db->fetchAll(
            "SELECT * FROM comments
             WHERE post_id = ? AND parent_id IS NULL
             ORDER BY created_at DESC, id DESC
             LIMIT ?, ?",
            [$postId, $offset, $limit]
        );

        foreach ($roots as &$root) {
            $root['replies'] = $this->getReplies((int)$root['id'], $replyLimit);
        }

        return $roots;
    }

    public function getReplies(int $parentId, int $limit = 10): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM comments
             WHERE parent_id = ?
             ORDER BY created_at ASC, id ASC
             LIMIT ?",
            [$parentId, max(1, min(50, $limit))]
        );
    }

    public function getByPostId(int $postId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM comments WHERE post_id = ? ORDER BY created_at DESC LIMIT ?, ?";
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
        $postId = (int)$comment['post_id'];
        $removed = 1;
        if ($comment['parent_id'] === null) {
            $removed += (int)($this->db->fetch(
                "SELECT COUNT(*) AS cnt FROM comments WHERE parent_id = ?",
                [$id]
            )['cnt'] ?? 0);
        }

        $this->db->execute("DELETE FROM comments WHERE id = ?", [$id]);
        $this->db->execute(
            "UPDATE posts SET comments_count = GREATEST(comments_count - ?, 0) WHERE id = ?",
            [$removed, $postId]
        );
        return true;
    }
}
