<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Redis\RedisConnection;
use BoxPHP\Event\EventDispatcher;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Services\PostService;
use BoxPHP\Writer\Tests\TestCase;

class PostServiceTest extends TestCase
{
    private PostService $postService;
    private array $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $redis = new RedisConnection();
        $events = new EventDispatcher();

        $postModel = new Post($db);
        $userModel = new User($db);
        $followModel = new Follow($db);

        $this->postService = $this->getMockBuilder(PostService::class)
            ->setConstructorArgs([$postModel, $userModel, $followModel])
            ->onlyMethods(['emitEvent'])
            ->getMock();

        $this->testUser = $this->createTestUser();
    }

    public function testCreatePost(): void
    {
        $id = $this->postService->create([
            'user_id' => $this->testUser['id'],
            'content' => 'Test post from service',
        ]);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindPostById(): void
    {
        $postData = $this->createTestPost($this->testUser['id']);
        $post = $this->postService->findById($postData['id']);
        $this->assertNotNull($post);
        $this->assertEquals($postData['content'], $post['content']);
    }

    public function testLikeAndUnlike(): void
    {
        $postData = $this->createTestPost($this->testUser['id']);

        $result = $this->postService->like($postData['id'], $this->testUser['id']);
        $this->assertTrue($result);

        $result = $this->postService->unlike($postData['id'], $this->testUser['id']);
        $this->assertTrue($result);
    }

    public function testCollectAndUncollect(): void
    {
        $postData = $this->createTestPost($this->testUser['id']);

        $result = $this->postService->collect($postData['id'], $this->testUser['id']);
        $this->assertTrue($result);

        $result = $this->postService->uncollect($postData['id'], $this->testUser['id']);
        $this->assertTrue($result);
    }

    public function testSearch(): void
    {
        $this->createTestPost($this->testUser['id'], ['content' => 'Unique search keyword']);
        $results = $this->postService->search('Unique search keyword');
        $this->assertCount(1, $results['posts']);
    }
}
