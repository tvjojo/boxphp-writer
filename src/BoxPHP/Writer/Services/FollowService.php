<?php
/**
 * BoxPHP Writer - 关注服务
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Follow;

class FollowService extends BaseService
{
    /**
     * @var \BoxPHP\Writer\Models\Follow 关注模型
     */
    protected Follow $followModel;

    /**
     * FollowService 构造函数
     */
    public function __construct(Follow $followModel)
    {
        parent::__construct(
            $followModel->db,
            $followModel->redis ?? null,
            $followModel->events ?? null
        );
        $this->followModel = $followModel;
    }

    /**
     * 关注用户
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return bool 是否成功
     */
    public function follow(int $followerId, int $followeeId): bool
    {
        $result = $this->followModel->create($followerId, $followeeId);
        if ($result) {
            $this->emitEvent('user.follow', ['follower_id' => $followerId, 'followee_id' => $followeeId]);
        }
        return $result;
    }

    /**
     * 取消关注
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return bool 是否成功
     */
    public function unfollow(int $followerId, int $followeeId): bool
    {
        $result = $this->followModel->unfollow($followerId, $followeeId);
        if ($result) {
            $this->emitEvent('user.unfollow', ['follower_id' => $followerId, 'followee_id' => $followeeId]);
        }
        return $result;
    }

    /**
     * 检查是否关注
     *
     * @param int $followerId 关注者ID
     * @param int $followeeId 被关注者ID
     * @return bool 是否关注
     */
    public function isFollowing(int $followerId, int $followeeId): bool
    {
        return $this->followModel->isFollowing($followerId, $followeeId);
    }

    /**
     * 获取关注者
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注者列表
     */
    public function getFollowers(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $data = $this->followModel->getFollowers($userId);

        $total = count($data);
        $pageCount = ceil($total / $limit);
        $paginatedData = array_slice($data, $offset, $limit);

        return [
            'data' => $paginatedData,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'last_page' => $pageCount
            ]
        ];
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
        $offset = ($page - 1) * $limit;
        $data = $this->followModel->getFollowing($userId);

        $total = count($data);
        $pageCount = ceil($total / $limit);
        $paginatedData = array_slice($data, $offset, $limit);

        return [
            'data' => $paginatedData,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'last_page' => $pageCount
            ]
        ];
    }
}