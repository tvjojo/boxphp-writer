<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\Comment;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Tests\TestCase;

class ModelTest extends TestCase
{
    private User $userModel;
    private Post $postModel;
    private Comment $commentModel;
    private Follow $followModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->userModel = new User($db);
        $this->postModel = new Post($db);
        $this->commentModel = new Comment($db);
        $this->followModel = new Follow($db);
    }

    public function testCreateUser(): void
    {
        $id = $this->userModel->create([
            'username' => 'testuser_' . uniqid(),
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
        ]);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindUserById(): void
    {
        $userData = $this->createTestUser();
        $user = $this->userModel->findById($userData['id']);
        $this->assertNotNull($user);
        $this->assertEquals($userData['username'], $user['username']);
    }

    public function testFindUserByUsername(): void
    {
        $userData = $this->createTestUser();
        $user = $this->userModel->findByUsername($userData['username']);
        $this->assertNotNull($user);
        $this->assertEquals($userData['id'], $user['id']);
    }

    public function testFindUserByEmail(): void
    {
        $userData = $this->createTestUser();
        $user = $this->userModel->findByEmail($userData['email']);
        $this->assertNotNull($user);
        $this->assertEquals($userData['id'], $user['id']);
    }

    public function testUpdateUser(): void
    {
        $userData = $this->createTestUser();
        $result = $this->userModel->update($userData['id'], ['bio' => 'Hello world']);
        $this->assertTrue($result);

        $user = $this->userModel->findById($userData['id']);
        $this->assertEquals('Hello world', $user['bio']);
    }

    public function testDeleteUser(): void
    {
        $userData = $this->createTestUser();
        $result = $this->userModel->delete($userData['id']);
        $this->assertTrue($result);

        $user = $this->userModel->findById($userData['id']);
        $this->assertNull($user);
    }

    public function testCreatePost(): void
    {
        $userData = $this->createTestUser();
        $id = $this->postModel->create([
            'user_id' => $userData['id'],
            'content' => 'Hello World! This is my first post.',
        ]);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindPostById(): void
    {
        $userData = $this->createTestUser();
        $postData = $this->createTestPost($userData['id']);

        $post = $this->postModel->findById($postData['id']);
        $this->assertNotNull($post);
        $this->assertEquals($postData['content'], $post['content']);
        $this->assertEquals($userData['username'], $post['username']);
    }

    public function testLikePost(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);
        $postData = $this->createTestPost($userA['id']);

        $result = $this->postModel->like($postData['id'], $userB['id']);
        $this->assertTrue($result);

        $result = $this->postModel->like($postData['id'], $userB['id']);
        $this->assertFalse($result, 'Should not allow duplicate like');
    }

    public function testUnlikePost(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);
        $postData = $this->createTestPost($userA['id']);

        $this->postModel->like($postData['id'], $userB['id']);
        $result = $this->postModel->unlike($postData['id'], $userB['id']);
        $this->assertTrue($result);

        $result = $this->postModel->unlike($postData['id'], $userB['id']);
        $this->assertFalse($result, 'Should not allow unlike without like');
    }

    public function testCollectAndUncollectPost(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);
        $postData = $this->createTestPost($userA['id']);

        $result = $this->postModel->collect($postData['id'], $userB['id']);
        $this->assertTrue($result);

        $result = $this->postModel->collect($postData['id'], $userB['id']);
        $this->assertFalse($result, 'Should not allow duplicate collect');

        $result = $this->postModel->uncollect($postData['id'], $userB['id']);
        $this->assertTrue($result);
    }

    public function testCreateComment(): void
    {
        $userData = $this->createTestUser();
        $postData = $this->createTestPost($userData['id']);

        $id = $this->commentModel->create([
            'post_id' => $postData['id'],
            'user_id' => $userData['id'],
            'content' => 'Great post!',
        ]);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testGetCommentsByPostId(): void
    {
        $userData = $this->createTestUser();
        $postData = $this->createTestPost($userData['id']);

        $this->commentModel->create([
            'post_id' => $postData['id'],
            'user_id' => $userData['id'],
            'content' => 'Comment 1',
        ]);
        $this->commentModel->create([
            'post_id' => $postData['id'],
            'user_id' => $userData['id'],
            'content' => 'Comment 2',
        ]);

        $comments = $this->commentModel->getByPostId($postData['id']);
        $this->assertCount(2, $comments);
        $contents = array_column($comments, 'content');
        $this->assertContains('Comment 1', $contents);
        $this->assertContains('Comment 2', $contents);
    }

    public function testDeleteComment(): void
    {
        $userData = $this->createTestUser();
        $postData = $this->createTestPost($userData['id']);

        $id = $this->commentModel->create([
            'post_id' => $postData['id'],
            'user_id' => $userData['id'],
            'content' => 'To be deleted',
        ]);

        $result = $this->commentModel->deleteById($id, $userData['id']);
        $this->assertTrue($result);
    }

    public function testFollowUser(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);

        $result = $this->followModel->create($userA['id'], $userB['id']);
        $this->assertTrue($result);

        $result = $this->followModel->create($userA['id'], $userB['id']);
        $this->assertFalse($result, 'Should not allow duplicate follow');

        $this->assertTrue($this->followModel->isFollowing($userA['id'], $userB['id']));
        $this->assertFalse($this->followModel->isFollowing($userB['id'], $userA['id']));
    }

    public function testUnfollowUser(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);

        $this->followModel->create($userA['id'], $userB['id']);
        $result = $this->followModel->unfollow($userA['id'], $userB['id']);
        $this->assertTrue($result);

        $this->assertFalse($this->followModel->isFollowing($userA['id'], $userB['id']));
    }

    public function testGetFollowersAndFollowing(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);
        $userC = $this->createTestUser(['username' => 'userC_' . uniqid()]);

        $this->followModel->create($userB['id'], $userA['id']);
        $this->followModel->create($userC['id'], $userA['id']);

        $followers = $this->followModel->getFollowers($userA['id']);
        $this->assertCount(2, $followers);

        $this->followModel->create($userA['id'], $userB['id']);
        $following = $this->followModel->getFollowing($userA['id']);
        $this->assertCount(1, $following);
    }

    public function testGetTimeline(): void
    {
        $userA = $this->createTestUser(['username' => 'userA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'userB_' . uniqid()]);

        $this->followModel->create($userA['id'], $userB['id']);

        $this->createTestPost($userA['id']);
        $this->createTestPost($userB['id']);

        $timeline = $this->postModel->getTimeline($userA['id']);
        $this->assertCount(2, $timeline);
    }

    public function testSearchPosts(): void
    {
        $userData = $this->createTestUser();
        $this->createTestPost($userData['id'], ['content' => 'Laravel is awesome']);
        $this->createTestPost($userData['id'], ['content' => 'PHP is great']);
        $this->createTestPost($userData['id'], ['content' => 'I love programming']);

        $results = $this->postModel->search('awesome', 'all');
        $this->assertCount(1, $results['posts']);
        $this->assertEquals('Laravel is awesome', $results['posts'][0]['content']);
    }

    public function testGetExplore(): void
    {
        $userData = $this->createTestUser();
        $this->createTestPost($userData['id'], ['content' => 'Popular post']);

        $results = $this->postModel->getExplore();
        $this->assertGreaterThanOrEqual(1, count($results));
    }
}
