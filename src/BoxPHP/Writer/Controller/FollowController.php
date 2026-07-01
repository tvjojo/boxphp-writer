<?php
/**
 * BoxPHP Writer - 关注控制器
 *
 * @package BoxPHP\Writer\Controller
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Controller;

use BoxPHP\Writer\Services\FollowService;

class FollowController extends BaseController
{
    /**
     * @var \BoxPHP\Writer\Services\FollowService 关注服务
     */
    protected FollowService $followService;

    /**
     * FollowController 构造函数
     */
    public function __construct(FollowService $followService)
    {
        parent::__construct($followService->response);
        $this->followService = $followService;
    }

    /**
     * 关注用户
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return array 关注结果
     */
    public function follow(int $followerId, int $followeeId): array
    {
        $result = $this->followService->follow($followerId, $followeeId);
        if ($result) {
            return $this->response->json(['success' => true], 201);
        } else {
            return $this->response->json(['error' => '关注失败，可能已经关注'], 400);
        }
    }

    /**
     * 取消关注
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return array 取消关注结果
     */
    public function unfollow(int $followerId, int $followeeId): array
    {
        $result = $this->followService->unfollow($followerId, $followeeId);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '取消关注失败，可能没有关注'], 400);
        }
    }

    /**
     * 检查是否关注
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return array 检查结果
     */
    public function isFollowing(int $followerId, int $followeeId): array
    {
        $result = $this->followService->isFollowing($followerId, $followeeId);
        return $this->response->json(['is_following' => $result]);
    }

    /**
     * 获取关注者
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注者
     */
    public function getFollowers(int $userId, int $page = 1, int $limit = 20): array
    {
        $followers = $this->followService->getFollowers($userId, $page, $limit);
        return $this->response->json($followers);
    }

    /**
     * 获取关注列表
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注列表
     */
    public function getFollowing(int $userId, int $page = 1, int $limit = 20): array
    {
        $following = $this->followService->getFollowing($userId, $page, $limit);
        return $this->response->json($following);
    }
}