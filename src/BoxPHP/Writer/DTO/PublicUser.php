<?php

namespace BoxPHP\Writer\DTO;

/**
 * 公开用户资料的字段白名单。模型记录不得直接作为 API 响应返回。
 */
final class PublicUser
{
    public static function fromRecord(array $user): array
    {
        $username = (string)($user['username'] ?? '');

        return [
            'id' => (int)($user['id'] ?? 0),
            'username' => $username,
            'nickname' => $user['nickname'] ?? null,
            'displayName' => $user['displayName'] ?? ($user['nickname'] ?? $username),
            'avatar' => $user['avatar'] ?? '',
            'bio' => $user['bio'] ?? '',
            'followersCount' => (int)($user['followersCount'] ?? 0),
            'followingCount' => (int)($user['followingCount'] ?? 0),
            'postsCount' => (int)($user['postsCount'] ?? 0),
            'isFollowing' => (bool)($user['isFollowing'] ?? false),
        ];
    }
}
