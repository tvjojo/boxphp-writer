<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Writer\DTO\PublicUser;
use PHPUnit\Framework\TestCase;

class PublicUserTest extends TestCase
{
    public function testPublicUserUsesWhitelistAndExcludesSensitiveFields(): void
    {
        $record = [
            'id' => '7',
            'username' => 'alice',
            'nickname' => 'Alice',
            'avatar' => '/avatar.png',
            'bio' => 'Writer',
            'email' => 'private@example.test',
            'phone' => '13800000000',
            'password' => 'password-hash',
            'password_hash' => 'legacy-hash',
            'status' => 'banned',
            'is_admin' => true,
            'internal_notes' => 'private',
            'followersCount' => '12',
            'followingCount' => 3,
            'postsCount' => 4,
            'isFollowing' => 1,
        ];

        $public = PublicUser::fromRecord($record);

        self::assertSame([
            'id', 'username', 'nickname', 'displayName', 'avatar', 'bio',
            'followersCount', 'followingCount', 'postsCount', 'isFollowing',
        ], array_keys($public));
        self::assertSame(7, $public['id']);
        self::assertSame('Alice', $public['displayName']);
        self::assertSame(12, $public['followersCount']);
        self::assertTrue($public['isFollowing']);
        foreach (['password', 'password_hash', 'email', 'phone', 'status', 'is_admin', 'internal_notes'] as $field) {
            self::assertArrayNotHasKey($field, $public);
        }
        self::assertStringNotContainsString('private@example.test', json_encode($public));
        self::assertStringNotContainsString('password-hash', json_encode($public));
    }

    public function testDisplayNameFallsBackToUsername(): void
    {
        $public = PublicUser::fromRecord(['id' => 1, 'username' => 'bob']);

        self::assertSame('bob', $public['displayName']);
        self::assertSame('', $public['avatar']);
        self::assertSame('', $public['bio']);
        self::assertSame(0, $public['followersCount']);
        self::assertFalse($public['isFollowing']);
    }
}
