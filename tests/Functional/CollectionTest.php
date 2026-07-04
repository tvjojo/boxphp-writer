<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Collection;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Tests\TestCase;

class CollectionTest extends TestCase
{
    private Collection $collectionModel;
    private Post $postModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->collectionModel = new Collection($db);
        $this->postModel = new Post($db);
    }

    public function testCreateCollection(): void
    {
        $user = $this->createTestUser();
        $id = $this->collectionModel->create([
            'user_id' => $user['id'],
            'name' => 'My Collection ' . uniqid(),
        ]);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindCollection(): void
    {
        $user = $this->createTestUser();
        $name = 'Travel Diaries ' . uniqid();
        $id = $this->collectionModel->create([
            'user_id' => $user['id'],
            'name' => $name,
        ]);

        $collection = $this->collectionModel->findById($id);
        $this->assertNotNull($collection);
        $this->assertEquals($name, $collection['name']);
        $this->assertEquals($user['username'], $collection['username']);
    }

    public function testGetByUserId(): void
    {
        $user = $this->createTestUser();
        $this->collectionModel->create(['user_id' => $user['id'], 'name' => 'C1']);
        $this->collectionModel->create(['user_id' => $user['id'], 'name' => 'C2']);

        $collections = $this->collectionModel->getByUserId($user['id']);
        $this->assertCount(2, $collections);
    }

    public function testUpdateCollection(): void
    {
        $user = $this->createTestUser();
        $id = $this->collectionModel->create([
            'user_id' => $user['id'],
            'name' => 'Original Name',
        ]);

        $this->assertTrue($this->collectionModel->updateById($id, [
            'name' => 'Updated Name',
            'description' => 'New description',
        ]));

        $updated = $this->collectionModel->findById($id);
        $this->assertEquals('Updated Name', $updated['name']);
        $this->assertEquals('New description', $updated['description']);
    }

    public function testAddAndRemovePost(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);
        $collection = $this->createTestCollection($user['id']);

        $this->assertTrue($this->collectionModel->addPost($collection['id'], $post['id']));

        $posts = $this->collectionModel->getPosts($collection['id']);
        $this->assertCount(1, $posts);

        $updated = $this->collectionModel->findById($collection['id']);
        $this->assertEquals(1, $updated['posts_count']);

        $this->assertTrue($this->collectionModel->removePost($collection['id'], $post['id']));

        $posts = $this->collectionModel->getPosts($collection['id']);
        $this->assertCount(0, $posts);
    }

    public function testPublicCollections(): void
    {
        $user = $this->createTestUser();
        $this->createTestCollection($user['id'], ['is_public' => 1]);
        $this->createTestCollection($user['id'], ['is_public' => 1]);

        $public = $this->collectionModel->getPublicCollections(1, 20);
        $this->assertGreaterThanOrEqual(2, count($public));
    }

    public function testSearchCollections(): void
    {
        $user = $this->createTestUser();
        $unique = 'unique_name_' . uniqid();
        $this->createTestCollection($user['id'], ['name' => $unique]);

        $results = $this->collectionModel->search($unique);
        $this->assertCount(1, $results);
    }

    public function testDeleteCollection(): void
    {
        $user = $this->createTestUser();
        $collection = $this->createTestCollection($user['id']);

        $this->assertTrue($this->collectionModel->deleteById($collection['id'], $user['id']));
        $this->assertNull($this->collectionModel->findById($collection['id']));
    }

    public function testDeleteCollectionNonOwner(): void
    {
        $owner = $this->createTestUser(['username' => 'owner_' . uniqid()]);
        $other = $this->createTestUser(['username' => 'other_' . uniqid()]);
        $collection = $this->createTestCollection($owner['id']);

        $this->assertFalse($this->collectionModel->deleteById($collection['id'], $other['id']));
    }

    private function createTestCollection(int $userId, array $overrides = []): array
    {
        $data = array_merge([
            'user_id' => $userId,
            'name' => 'Test Collection ' . uniqid(),
        ], $overrides);
        $id = $this->collectionModel->create($data);
        $data['id'] = $id;
        return $data;
    }
}
