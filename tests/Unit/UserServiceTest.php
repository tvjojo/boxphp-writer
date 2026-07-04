<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Redis\RedisConnection;
use BoxPHP\Event\EventDispatcher;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Services\UserService;
use BoxPHP\Writer\Tests\TestCase;

class UserServiceTest extends TestCase
{
    private UserService $userService;
    private User $userModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $redis = new RedisConnection();
        $events = new EventDispatcher();

        $this->userModel = new User($db);
        $this->userService = new UserService($this->userModel);
    }

    public function testCreateUser(): void
    {
        $id = $this->userService->create([
            'username' => 'svc_user_' . uniqid(),
            'email' => 'svc_' . uniqid() . '@example.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
        ]);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testFindByUsername(): void
    {
        $userData = $this->createTestUser();
        $user = $this->userService->findByUsername($userData['username']);
        $this->assertNotNull($user);
        $this->assertEquals($userData['id'], $user['id']);
    }

    public function testFindByEmail(): void
    {
        $userData = $this->createTestUser();
        $user = $this->userService->findByEmail($userData['email']);
        $this->assertNotNull($user);
    }

    public function testUpdateUser(): void
    {
        $userData = $this->createTestUser();
        $result = $this->userService->update($userData['id'], ['bio' => 'Updated bio']);
        $this->assertTrue($result);

        $user = $this->userService->findById($userData['id']);
        $this->assertEquals('Updated bio', $user['bio']);
    }

    public function testDeleteUser(): void
    {
        $userData = $this->createTestUser();
        $result = $this->userService->delete($userData['id']);
        $this->assertTrue($result);

        $user = $this->userService->findById($userData['id']);
        $this->assertNull($user);
    }

    public function testGetFollowingAndFollowers(): void
    {
        $userA = $this->createTestUser(['username' => 'svcA_' . uniqid()]);
        $userB = $this->createTestUser(['username' => 'svcB_' . uniqid()]);

        $followModel = new Follow(self::getConnection());
        $followModel->create($userA['id'], $userB['id']);

        $following = $this->userService->getFollowing($userA['id']);
        $this->assertCount(1, $following);

        $followers = $this->userService->getFollowers($userB['id']);
        $this->assertCount(1, $followers);
    }
}
