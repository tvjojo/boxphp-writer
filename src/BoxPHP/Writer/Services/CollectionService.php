<?php

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Collection;

class CollectionService extends BaseService
{
    protected Collection $collectionModel;

    public function __construct(Collection $collectionModel)
    {
        parent::__construct($collectionModel->db);
        $this->collectionModel = $collectionModel;
    }

    public function create(array $data): int
    {
        return $this->collectionModel->create($data);
    }

    public function update(int $id, array $data): bool
    {
        return $this->collectionModel->updateById($id, $data);
    }

    public function findById(int $id): ?array
    {
        return $this->collectionModel->findById($id);
    }

    public function getByUserId(int $userId): array
    {
        return $this->collectionModel->getByUserId($userId);
    }

    public function getPublicCollections(int $page = 1, int $limit = 20): array
    {
        return $this->collectionModel->getPublicCollections($page, $limit);
    }

    public function search(string $keyword, int $limit = 20): array
    {
        return $this->collectionModel->search($keyword, $limit);
    }

    public function addPost(int $collectionId, int $postId): bool
    {
        return $this->collectionModel->addPost($collectionId, $postId);
    }

    public function removePost(int $collectionId, int $postId): bool
    {
        return $this->collectionModel->removePost($collectionId, $postId);
    }

    public function getPosts(int $collectionId, int $page = 1, int $limit = 20): array
    {
        return $this->collectionModel->getPosts($collectionId, $page, $limit);
    }

    public function delete(int $id, int $userId): bool
    {
        return $this->collectionModel->deleteById($id, $userId);
    }
}
