<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Tests\TestCase;

class FollowTest extends TestCase
{
    private Follow $followModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->followModel = new Follow(self::getConnection());
    }

    public function testFollowUnfollowFlow(): void
    {
        $alice = $this->createTestUser(['username' => 'flowA_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'flowB_' . uniqid()]);

        // Follow
        $this->assertTrue($this->followModel->create($alice['id'], $bob['id']));
        $this->assertTrue($this->followModel->isFollowing($alice['id'], $bob['id']));

        // Cannot follow self
        $this->assertFalse($this->followModel->create($alice['id'], $alice['id']));

        // Cannot duplicate follow
        $this->assertFalse($this->followModel->create($alice['id'], $bob['id']));

        // Unfollow
        $this->assertTrue($this->followModel->unfollow($alice['id'], $bob['id']));
        $this->assertFalse($this->followModel->isFollowing($alice['id'], $bob['id']));
    }

    public function testFollowersAndFollowing(): void
    {
        $alice = $this->createTestUser(['username' => 'netA_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'netB_' . uniqid()]);
        $carol = $this->createTestUser(['username' => 'netC_' . uniqid()]);

        // Bob and Carol follow Alice
        $this->followModel->create($bob['id'], $alice['id']);
        $this->followModel->create($carol['id'], $alice['id']);

        $followers = $this->followModel->getFollowers($alice['id']);
        $this->assertCount(2, $followers);

        $followingBob = $this->followModel->getFollowing($bob['id']);
        $this->assertCount(1, $followingBob);
        $this->assertEquals($alice['id'], $followingBob[0]['id']);

        // Alice follows Bob
        $this->followModel->create($alice['id'], $bob['id']);
        $followingAlice = $this->followModel->getFollowing($alice['id']);
        $this->assertCount(1, $followingAlice);
    }

    public function testBidirectionalFollow(): void
    {
        $alice = $this->createTestUser(['username' => 'biA_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'biB_' . uniqid()]);

        $this->followModel->create($alice['id'], $bob['id']);
        $this->followModel->create($bob['id'], $alice['id']);

        $this->assertTrue($this->followModel->isFollowing($alice['id'], $bob['id']));
        $this->assertTrue($this->followModel->isFollowing($bob['id'], $alice['id']));
    }

    public function testFollowThenDeleteUserCascades(): void
    {
        $alice = $this->createTestUser(['username' => 'cscA_' . uniqid()]);
        $bob = $this->createTestUser(['username' => 'cscB_' . uniqid()]);

        $this->followModel->create($alice['id'], $bob['id']);

        // Delete bob (cascade should remove follow)
        $bobModel = new \BoxPHP\Writer\Models\User(self::getConnection());
        $bobModel->delete($bob['id']);

        $followers = $this->followModel->getFollowers($alice['id']);
        $this->assertCount(0, $followers);
    }
}
