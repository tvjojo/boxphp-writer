<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Notification;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Services\NotificationService;
use BoxPHP\Writer\Tests\TestCase;

class NotificationTest extends TestCase
{
    private Notification $notificationModel;
    private NotificationService $notificationService;
    private User $userModel;

    protected function setUp(): void
    {
        parent::setUp();
        $db = self::getConnection();
        $this->notificationModel = new Notification($db);
        $this->notificationService = new NotificationService($this->notificationModel);
        $this->userModel = new User($db);
    }

    public function testCreateNotification(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from_' . uniqid()]);

        $id = $this->notificationModel->create([
            'user_id' => $user['id'],
            'from_user_id' => $from['id'],
            'type' => 'like',
            'post_id' => 1,
            'content' => 'Someone liked your post',
        ]);

        $this->assertGreaterThan(0, $id);
    }

    public function testGetNotifications(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from2_' . uniqid()]);

        $this->notificationModel->create([
            'user_id' => $user['id'],
            'from_user_id' => $from['id'],
            'type' => 'follow',
            'content' => 'started following you',
        ]);

        $notifications = $this->notificationModel->getByUserId($user['id']);
        $this->assertCount(1, $notifications);
        $this->assertEquals($from['id'], $notifications[0]['from_user_id']);
    }

    public function testUnreadCount(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from3_' . uniqid()]);

        $this->notificationModel->create([
            'user_id' => $user['id'],
            'from_user_id' => $from['id'],
            'type' => 'like',
        ]);

        $this->assertEquals(1, $this->notificationModel->getUnreadCount($user['id']));
    }

    public function testMarkAsRead(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from4_' . uniqid()]);

        $id = $this->notificationModel->create([
            'user_id' => $user['id'],
            'from_user_id' => $from['id'],
            'type' => 'like',
        ]);

        $this->assertTrue($this->notificationModel->markAsRead($id, $user['id']));
        $this->assertEquals(0, $this->notificationModel->getUnreadCount($user['id']));
    }

    public function testMarkAllAsRead(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from5_' . uniqid()]);

        $this->notificationModel->create(['user_id' => $user['id'], 'from_user_id' => $from['id'], 'type' => 'like']);
        $this->notificationModel->create(['user_id' => $user['id'], 'from_user_id' => $from['id'], 'type' => 'comment']);

        $this->assertTrue($this->notificationModel->markAllAsRead($user['id']));
        $this->assertEquals(0, $this->notificationModel->getUnreadCount($user['id']));
    }

    public function testNotificationServiceCreate(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from6_' . uniqid()]);

        $id = $this->notificationService->create($user['id'], $from['id'], 'follow');
        $this->assertGreaterThan(0, $id);
    }

    public function testNotificationServiceUnreadCount(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from7_' . uniqid()]);

        $this->notificationService->create($user['id'], $from['id'], 'follow');

        $count = $this->notificationService->getUnreadCount($user['id']);
        $this->assertEquals(1, $count);
    }

    public function testNotificationServiceMarkAllAsRead(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from8_' . uniqid()]);

        $this->notificationService->create($user['id'], $from['id'], 'like');
        $this->notificationService->create($user['id'], $from['id'], 'comment');

        $this->assertTrue($this->notificationService->markAllAsRead($user['id']));
        $this->assertEquals(0, $this->notificationService->getUnreadCount($user['id']));
    }

    public function testNotifyFollow(): void
    {
        $followee = $this->createTestUser(['username' => 'followee_' . uniqid()]);
        $follower = $this->createTestUser(['username' => 'follower_' . uniqid()]);

        $this->notificationService->notifyFollow($followee['id'], $follower['id']);

        $notifications = $this->notificationModel->getByUserId($followee['id']);
        $this->assertCount(1, $notifications);
        $this->assertEquals($follower['id'], $notifications[0]['from_user_id']);
        $this->assertEquals('follow', $notifications[0]['type']);
    }

    public function testNotifyPostAuthor(): void
    {
        $author = $this->createTestUser(['username' => 'author_n_' . uniqid()]);
        $liker = $this->createTestUser(['username' => 'liker_n_' . uniqid()]);
        $post = $this->createTestPost($author['id']);

        $this->notificationService->notifyPostAuthor($post['id'], $liker['id'], 'like');

        $notifications = $this->notificationModel->getByUserId($author['id']);
        $this->assertCount(1, $notifications);
        $this->assertEquals('like', $notifications[0]['type']);
    }

    public function testNotifyFollowersOnPost(): void
    {
        $author = $this->createTestUser(['username' => 'author_nf_' . uniqid()]);
        $follower = $this->createTestUser(['username' => 'follower_nf_' . uniqid()]);

        $this->notificationModel->db->execute(
            "INSERT INTO follows (follower_id, followee_id, created_at) VALUES (?, ?, NOW())",
            [$follower['id'], $author['id']]
        );

        $post = $this->createTestPost($author['id'], ['content' => 'New post for followers!']);

        $this->notificationService->notifyFollowersOnPost($author['id'], $post['id'], 'New post for followers!');

        $notifications = $this->notificationModel->getByUserId($follower['id']);
        $this->assertCount(1, $notifications);
        $this->assertEquals('post', $notifications[0]['type']);
    }

    public function testDeleteNotification(): void
    {
        $user = $this->createTestUser();
        $from = $this->createTestUser(['username' => 'from_del_' . uniqid()]);

        $id = $this->notificationModel->create([
            'user_id' => $user['id'],
            'from_user_id' => $from['id'],
            'type' => 'like',
        ]);

        $this->assertTrue($this->notificationModel->deleteByUser($id, $user['id']));

        $notifications = $this->notificationModel->getByUserId($user['id']);
        $this->assertCount(0, $notifications);
    }
}
