<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Topic;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Services\PostService;
use BoxPHP\Writer\Tests\TestCase;

class TopicTest extends TestCase
{
    private Topic $topicModel;
    private Post $postModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->topicModel = new Topic($db);
        $this->postModel = new Post($db);
    }

    public function testCreateTopic(): void
    {
        $id = $this->topicModel->create(['name' => 'testtopic_' . uniqid()]);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindByName(): void
    {
        $name = 'topic_' . uniqid();
        $this->topicModel->create(['name' => $name]);

        $topic = $this->topicModel->findByName($name);
        $this->assertNotNull($topic);
        $this->assertEquals($name, $topic['name']);
    }

    public function testFindOrCreateExisting(): void
    {
        $name = 'existent_' . uniqid();
        $id1 = $this->topicModel->findOrCreate($name);
        $id2 = $this->topicModel->findOrCreate($name);
        $this->assertEquals($id1, $id2);
    }

    public function testFindOrCreateNew(): void
    {
        $name = 'newtopic_' . uniqid();
        $id = $this->topicModel->findOrCreate($name);
        $this->assertGreaterThan(0, $id);
    }

    public function testExtractTopics(): void
    {
        $topics = Topic::extractTopics('Hello #world# this is #test#');
        $this->assertCount(2, $topics);
        $this->assertEquals('world', $topics[0]);
        $this->assertEquals('test', $topics[1]);
    }

    public function testExtractTopicsEmpty(): void
    {
        $topics = Topic::extractTopics('Hello world no hashtags');
        $this->assertCount(0, $topics);
    }

    public function testExtractTopicsChinese(): void
    {
        $topics = Topic::extractTopics('你好#世界#这是#测试#');
        $this->assertCount(2, $topics);
        $this->assertEquals('世界', $topics[0]);
        $this->assertEquals('测试', $topics[1]);
    }

    public function testAttachAndDetachPost(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);
        $topicId = $this->topicModel->create(['name' => 'attachtopic_' . uniqid()]);

        $this->topicModel->attachToPost($post['id'], $topicId);
        $postIds = $this->topicModel->getPostIds($topicId);
        $this->assertContains($post['id'], $postIds);

        $topic = $this->topicModel->find((int)$topicId);
        $this->assertEquals(1, $topic['posts_count']);

        $this->topicModel->detachFromPost($post['id'], $topicId);
        $postIds = $this->topicModel->getPostIds($topicId);
        $this->assertCount(0, $postIds);
    }

    public function testFollowUnfollow(): void
    {
        $user = $this->createTestUser();
        $topicId = $this->topicModel->create(['name' => 'followtopic_' . uniqid()]);

        $this->assertTrue($this->topicModel->follow($topicId, $user['id']));
        $this->assertFalse($this->topicModel->follow($topicId, $user['id']));
        $this->assertTrue($this->topicModel->isFollowing($topicId, $user['id']));

        $topic = $this->topicModel->find((int)$topicId);
        $this->assertEquals(1, $topic['followers_count']);

        $this->assertTrue($this->topicModel->unfollow($topicId, $user['id']));
        $this->assertFalse($this->topicModel->isFollowing($topicId, $user['id']));
    }

    public function testSearch(): void
    {
        $name = 'searchme_' . uniqid();
        $this->topicModel->create(['name' => $name]);

        $results = $this->topicModel->search($name);
        $this->assertCount(1, $results);
    }

    public function testTrending(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);

        $popularId = $this->topicModel->create(['name' => 'popular_topic']);
        $unpopularId = $this->topicModel->create(['name' => 'unpopular_topic']);

        $this->topicModel->attachToPost($post['id'], $popularId);

        $trending = $this->topicModel->getTrending(10);
        $trendingIds = array_column($trending, 'id');
        $this->assertContains($popularId, $trendingIds);
    }

    public function testPostServiceAutoExtractsTopics(): void
    {
        $user = $this->createTestUser();
        $db = self::getConnection();

        $postService = new PostService(
            $this->postModel,
            new \BoxPHP\Writer\Models\User($db),
            new \BoxPHP\Writer\Models\Follow($db),
            $this->topicModel
        );

        $id = $postService->create([
            'user_id' => $user['id'],
            'content' => 'Check out #php# and #testing# topics!',
        ]);

        $phpTopic = $this->topicModel->findByName('php');
        $this->assertNotNull($phpTopic);

        $testingTopic = $this->topicModel->findByName('testing');
        $this->assertNotNull($testingTopic);

        $postIds = $this->topicModel->getPostIds((int)$phpTopic['id']);
        $this->assertContains($id, $postIds);
    }
}
