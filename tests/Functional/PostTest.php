<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Tests\TestCase;

class PostTest extends TestCase
{
    private Post $postModel;
    private User $userModel;
    private Follow $followModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->postModel = new Post($db);
        $this->userModel = new User($db);
        $this->followModel = new Follow($db);
    }

    public function testFullPostLifecycle(): void
    {
        $user = $this->createTestUser();

        // Create
        $id = $this->postModel->create([
            'user_id' => $user['id'],
            'content' => 'My first microblog post!',
            'type' => 'text',
        ]);
        $this->assertGreaterThan(0, $id);

        // Read
        $post = $this->postModel->findById($id);
        $this->assertNotNull($post);
        $this->assertEquals('My first microblog post!', $post['content']);

        // Soft delete
        $this->assertTrue($this->postModel->softDelete($id, $user['id']));
        $this->assertNull($this->postModel->findById($id));
    }

    public function testPostWithImages(): void
    {
        $user = $this->createTestUser();
        $id = $this->postModel->create([
            'user_id' => $user['id'],
            'content' => 'Check out my photos!',
            'type' => 'image',
            'images' => ['photo1.jpg', 'photo2.jpg'],
        ]);
        $post = $this->postModel->findById($id);
        $images = is_string($post['images']) ? json_decode($post['images'], true) : ($post['images'] ?? []);
        $this->assertIsArray($images);
        $this->assertCount(2, $images);
    }

    public function testLikeWorkflow(): void
    {
        $author = $this->createTestUser(['username' => 'author_' . uniqid()]);
        $liker = $this->createTestUser(['username' => 'liker_' . uniqid()]);
        $post = $this->createTestPost($author['id']);

        // Like
        $this->assertTrue($this->postModel->like($post['id'], $liker['id']));

        // Duplicate like should fail
        $this->assertFalse($this->postModel->like($post['id'], $liker['id']));

        // Unlike
        $this->assertTrue($this->postModel->unlike($post['id'], $liker['id']));

        // Double unlike should fail
        $this->assertFalse($this->postModel->unlike($post['id'], $liker['id']));
    }

    public function testCollectWorkflow(): void
    {
        $author = $this->createTestUser(['username' => 'author2_' . uniqid()]);
        $collector = $this->createTestUser(['username' => 'collector_' . uniqid()]);
        $post = $this->createTestPost($author['id']);

        $this->assertTrue($this->postModel->collect($post['id'], $collector['id']));
        $this->assertFalse($this->postModel->collect($post['id'], $collector['id']));
        $this->assertTrue($this->postModel->uncollect($post['id'], $collector['id']));
        $this->assertFalse($this->postModel->uncollect($post['id'], $collector['id']));
    }

    public function testExplorePosts(): void
    {
        $user = $this->createTestUser();
        $this->createTestPost($user['id'], ['content' => 'Popular post A']);
        $this->createTestPost($user['id'], ['content' => 'Popular post B']);
        $this->createTestPost($user['id'], ['content' => 'Popular post C']);

        $explore = $this->postModel->getExplore(1, 2);
        $this->assertCount(2, $explore);
    }

    public function testSoftDeleteByNonOwner(): void
    {
        $author = $this->createTestUser(['username' => 'author3_' . uniqid()]);
        $other = $this->createTestUser(['username' => 'other_' . uniqid()]);
        $post = $this->createTestPost($author['id']);

        // Other user cannot delete
        $this->assertFalse($this->postModel->softDelete($post['id'], $other['id']));

        // Post still exists
        $this->assertNotNull($this->postModel->findById($post['id']));
    }

    public function testPostCommentsCount(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);

        $this->postModel->db->execute(
            "INSERT INTO comments (post_id, user_id, content, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            [$post['id'], $user['id'], 'Comment 1']
        );

        $this->postModel->db->execute(
            "UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?",
            [$post['id']]
        );

        $result = $this->postModel->findById($post['id']);
        $this->assertEquals(1, $result['comments_count']);
    }

    public function testPostUpdate(): void
    {
        $user = $this->createTestUser();
        $id = $this->postModel->create([
            'user_id' => $user['id'],
            'content' => 'Original content',
            'type' => 'text',
        ]);

        $this->assertTrue($this->postModel->updateById($id, [
            'content' => 'Updated content',
            'type' => 'image',
        ]));

        $post = $this->postModel->findById($id);
        $this->assertEquals('Updated content', $post['content']);
        $this->assertEquals('image', $post['type']);
    }

    public function testPostShare(): void
    {
        $author = $this->createTestUser(['username' => 'share_author_' . uniqid()]);
        $sharer = $this->createTestUser(['username' => 'sharer_' . uniqid()]);
        $post = $this->createTestPost($author['id'], ['content' => 'Original post to share']);

        $this->assertTrue($this->postModel->share($post['id'], $sharer['id']));

        $this->assertTrue($this->postModel->hasShared($post['id'], $sharer['id']));
        $this->assertFalse($this->postModel->share($post['id'], $sharer['id']));

        $updated = $this->postModel->findById($post['id']);
        $this->assertEquals(1, $updated['shares_count']);
    }

    public function testExploreWithScoring(): void
    {
        $user = $this->createTestUser();
        $postA = $this->createTestPost($user['id'], ['content' => 'High engagement post']);
        $postB = $this->createTestPost($user['id'], ['content' => 'Low engagement post']);

        $this->postModel->db->execute(
            "UPDATE posts SET likes_count = 100, comments_count = 50 WHERE id = ?",
            [$postA['id']]
        );

        $explore = $this->postModel->getExplore(1, 10);
        $this->assertNotEmpty($explore);
        $this->assertArrayHasKey('score', $explore[0]);
        // Find our test posts and verify scoring
        $scores = [];
        foreach ($explore as $p) {
            if (in_array($p['id'], [$postA['id'], $postB['id']])) {
                $scores[$p['id']] = $p['score'];
            }
        }
        $this->assertArrayHasKey($postA['id'], $scores);
        $this->assertArrayHasKey($postB['id'], $scores);
        $this->assertGreaterThan($scores[$postB['id']], $scores[$postA['id']]);
    }
}
