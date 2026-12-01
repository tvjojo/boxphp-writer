<?php
/**
 * BoxPHP Writer - 用户控制器
 *
 * @package BoxPHP\Writer\Controller
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Controller;

use BoxPHP\Writer\DTO\PublicUser;
use BoxPHP\Writer\Services\UserService;

class UserController extends BaseController
{
    /**
     * @var \BoxPHP\Writer\Services\UserService 用户服务
     */
    protected UserService $userService;

    /**
     * UserController 构造函数
     */
    public function __construct(UserService $userService)
    {
        parent::__construct($userService->response);
        $this->userService = $userService;
    }

    /**
     * 获取用户
     *
     * @param int $id 用户ID
     * @return array 用户信息
     */
    public function getUser(int $id): array
    {
        $user = $this->userService->findById($id);
        if ($user) {
            return $this->response->json(PublicUser::fromRecord($user));
        } else {
            return $this->response->json(['error' => '用户不存在'], 404);
        }
    }

    /**
     * 创建用户
     *
     * @param array $data 用户数据
     * @return array 创建结果
     */
    public function createUser(array $data): array
    {
        $userId = $this->userService->create($data);
        return $this->response->json(['id' => $userId], 201);
    }

    /**
     * 更新用户信息
     *
     * @param int $id 用户ID
     * @param array $data 用户数据
     * @return array 更新结果
     */
    public function updateUser(int $id, array $data): array
    {
        $result = $this->userService->update($id, $data);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '用户不存在'], 404);
        }
    }

    /**
     * 删除用户
     *
     * @param int $id 用户ID
     * @return array 删除结果
     */
    public function deleteUser(int $id): array
    {
        $result = $this->userService->delete($id);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '用户不存在'], 404);
        }
    }

    /**
     * 获取用户关注列表
     *
     * @param int $id 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注列表
     */
    public function getFollowing(int $id, int $page = 1, int $limit = 20): array
    {
        $following = $this->userService->getFollowing($id, $page, $limit);
        return $this->response->json($following);
    }

    /**
     * 获取用户粉丝列表
     *
     * @param int $id 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 粉丝列表
     */
    public function getFollowers(int $id, int $page = 1, int $limit = 20): array
    {
        $followers = $this->userService->getFollowers($id, $page, $limit);
        return $this->response->json($followers);
    }

    /**
     * 获取用户动态
     *
     * @param int $id 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 动态
     */
    public function getTimeline(int $id, int $page = 1, int $limit = 20): array
    {
        $timeline = $this->userService->getTimeline($id, $page, $limit);
        return $this->response->json($timeline);
    }
}