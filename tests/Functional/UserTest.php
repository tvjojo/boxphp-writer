<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Services\UserService;
use BoxPHP\Writer\Tests\TestCase;

class UserTest extends TestCase
{
    private User $userModel;
    private Post $postModel;
    private Follow $followModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->userModel = new User($db);
        $this->postModel = new Post($db);
        $this->followModel = new Follow($db);
    }

    public function testFullUserLifecycle(): void
    {
        // Create
        $username = 'lifecycle_' . uniqid();
        $email = 'lifecycle_' . uniqid() . '@example.com';
        $id = $this->userModel->create([
            'username' => $username,
            'email' => $email,
            'password' => password_hash('pass', PASSWORD_DEFAULT),
        ]);
        $this->assertGreaterThan(0, $id);

        // Read
        $user = $this->userModel->findById($id);
        $this->assertEquals($username, $user['username']);

        // Update
        $this->userModel->update($id, ['bio' => 'My bio']);
        $user = $this->userModel->findById($id);
        $this->assertEquals('My bio', $user['bio']);

        // Delete
        $this->userModel->delete($id);
        $this->assertNull($this->userModel->findById($id));
    }

    public function testUserFollowWorkflow(): void
    {
        $alice = $this->createTestUser(['username' => 'alice_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'bob_' . uniqid()]);

        // Alice follows Bob
        $this->assertTrue($this->followModel->create($alice['id'], $bob['id']));

        // Check following status
        $this->assertTrue($this->followModel->isFollowing($alice['id'], $bob['id']));

        // Bob's followers should include Alice
        $followers = $this->followModel->getFollowers($bob['id']);
        $this->assertCount(1, $followers);
        $this->assertEquals($alice['id'], $followers[0]['id']);

        // Alice's following should include Bob
        $following = $this->followModel->getFollowing($alice['id']);
        $this->assertCount(1, $following);
        $this->assertEquals($bob['id'], $following[0]['id']);

        // Unfollow
        $this->assertTrue($this->followModel->unfollow($alice['id'], $bob['id']));
        $this->assertFalse($this->followModel->isFollowing($alice['id'], $bob['id']));
    }

    public function testUserTimeline(): void
    {
        $alice = $this->createTestUser(['username' => 'alice2_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'bob2_' . uniqid()]);

        // Alice follows Bob
        $this->followModel->create($alice['id'], $bob['id']);

        // Both post
        $this->createTestPost($alice['id'], ['content' => 'Hello from Alice']);
        $this->createTestPost($bob['id'], ['content' => 'Hello from Bob']);

        // Alice's timeline should include both
        $timeline = $this->userModel->getTimeline($alice['id']);
        $this->assertCount(2, $timeline);
    }

    public function testUserSearch(): void
    {
        $user = $this->createTestUser(['username' => 'searchuser_' . uniqid(), 'bio' => 'PHP Developer']);
        // Search by username in usercenterdb is handled via the route using $ucPdo
        // Local search tests should test post search
        $id = $this->postModel->create([
            'user_id' => $user['id'],
            'content' => 'PHP is great!',
        ]);
        $results = $this->postModel->search('PHP', 'posts');
        $this->assertCount(1, $results['posts']);
    }

    public function testDuplicateUsernamePrevention(): void
    {
        $username = 'dup_' . uniqid();
        $this->createTestUser(['username' => $username]);

        $this->expectException(\PDOException::class);
        $this->userModel->create([
            'username' => $username,
            'email' => 'other_' . uniqid() . '@example.com',
            'password' => password_hash('pass', PASSWORD_DEFAULT),
        ]);
    }

    public function testPasswordUpdateViaModel(): void
    {
        $user = $this->createTestUser(['password' => password_hash('oldpass', PASSWORD_DEFAULT)]);

        $hash = password_hash('newpass', PASSWORD_DEFAULT);
        $this->assertTrue($this->userModel->updatePassword($user['id'], $hash));

        $updated = $this->userModel->findById($user['id']);
        $this->assertTrue(password_verify('newpass', $updated['password']));
    }

    public function testPasswordUpdateViaService(): void
    {
        $service = new UserService($this->userModel);
        $user = $this->createTestUser(['password' => password_hash('oldpass', PASSWORD_DEFAULT)]);

        $this->assertTrue($service->updatePassword($user['id'], 'oldpass', 'newpass'));

        $updated = $this->userModel->findById($user['id']);
        $this->assertTrue(password_verify('newpass', $updated['password']));
    }

    public function testPasswordUpdateWithWrongOldPassword(): void
    {
        $service = new UserService($this->userModel);
        $user = $this->createTestUser(['password' => password_hash('oldpass', PASSWORD_DEFAULT)]);

        $this->assertFalse($service->updatePassword($user['id'], 'wrongpass', 'newpass'));
    }

    public function testPasswordReset(): void
    {
        $service = new UserService($this->userModel);
        $user = $this->createTestUser(['password' => password_hash('oldpass', PASSWORD_DEFAULT)]);

        $this->assertTrue($service->resetPassword($user['id'], 'resetpass'));

        $updated = $this->userModel->findById($user['id']);
        $this->assertTrue(password_verify('resetpass', $updated['password']));
    }

    public function testAuthenticate(): void
    {
        $service = new UserService($this->userModel);
        $username = 'auth_' . uniqid();
        $this->createTestUser([
            'username' => $username,
            'password' => password_hash('secret', PASSWORD_DEFAULT),
        ]);

        $result = $service->authenticate($username, 'secret');
        $this->assertNotNull($result);
        $this->assertEquals($username, $result['username']);

        $this->assertNull($service->authenticate($username, 'wrongpass'));
    }
}
