<?php

namespace BoxPHP\Writer\Models;

class Collection extends BaseModel
{
    public function create(array $data): int
    {
        $data['posts_count'] ??= 0;
        $data['is_public'] ??= 1;
        $data['created_at'] ??= date('Y-m-d H:i:s');
        $data['updated_at'] ??= date('Y-m-d H:i:s');
        return $this->save($data);
    }

    public function updateById(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    public function findById(int $id): ?array
    {
        $result = $this->db->fetch(
            "SELECT c.*, u.username, u.avatar
             FROM collections c
             JOIN users u ON c.user_id = u.id
             WHERE c.id = ?",
            [$id]
        );
        return $result ?: null;
    }

    public function getByUserId(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM collections WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
    }

    public function getPublicCollections(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        return $this->db->fetchAll(
            "SELECT c.*, u.username, u.avatar
             FROM collections c
             JOIN users u ON c.user_id = u.id
             WHERE c.is_public = 1
             ORDER BY c.posts_count DESC, c.created_at DESC
             LIMIT ?, ?",
            [$offset, $limit]
        );
    }

    public function search(string $keyword, int $limit = 20): array
    {
        return $this->db->fetchAll(
            "SELECT c.*, u.username, u.avatar
             FROM collections c
             JOIN users u ON c.user_id = u.id
             WHERE c.name LIKE ? AND c.is_public = 1
             ORDER BY c.posts_count DESC
             LIMIT ?",
            ["%{$keyword}%", $limit]
        );
    }

    public function addPost(int $collectionId, int $postId): bool
    {
        $this->db->execute(
            "UPDATE posts SET collection_id = ? WHERE id = ?",
            [$collectionId, $postId]
        );
        $this->db->execute(
            "UPDATE collections SET posts_count = posts_count + 1, updated_at = NOW() WHERE id = ?",
            [$collectionId]
        );
        return true;
    }

    public function removePost(int $collectionId, int $postId): bool
    {
        $this->db->execute(
            "UPDATE posts SET collection_id = NULL WHERE id = ? AND collection_id = ?",
            [$postId, $collectionId]
        );
        $this->db->execute(
            "UPDATE collections SET posts_count = GREATEST(posts_count - 1, 0), updated_at = NOW() WHERE id = ?",
            [$collectionId]
        );
        return true;
    }

    public function getPosts(int $collectionId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        return $this->db->fetchAll(
            "SELECT p.*, u.username, u.avatar
             FROM posts p
             JOIN users u ON p.user_id = u.id
             WHERE p.collection_id = ? AND p.deleted_at IS NULL
             ORDER BY p.created_at DESC
             LIMIT ?, ?",
            [$collectionId, $offset, $limit]
        );
    }

    public function deleteById(int $id, int $userId): bool
    {
        $collection = $this->findById($id);
        if (!$collection || $collection['user_id'] != $userId) {
            return false;
        }
        $this->db->execute(
            "UPDATE posts SET collection_id = NULL WHERE collection_id = ?",
            [$id]
        );
        return $this->delete($id);
    }
}
