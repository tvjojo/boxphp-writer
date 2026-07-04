<?php
/**
 * BoxPHP Writer - 用户服务
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\User;

class UserService extends BaseService
{
    /**
     * @var \BoxPHP\Writer\Models\User 用户模型
     */
    protected User $userModel;

    /**
     * UserService 构造函数
     */
    public function __construct(User $userModel)
    {
        parent::__construct(
            $userModel->db,
            $userModel->redis ?? null,
            $userModel->events ?? null
        );
        $this->userModel = $userModel;
    }

    /**
     * 创建用户
     *
     * @param array $data 用户数据
     * @return int 用户ID
     */
    public function create(array $data): int
    {
        return $this->userModel->create($data);
    }

    /**
     * 根据ID查找用户
     *
     * @param int $id 用户ID
     * @return array|null 用户数据
     */
    public function findById(int $id): ?array
    {
        return $this->userModel->findById($id);
    }

    /**
     * 根据用户名查找用户
     *
     * @param string $username 用户名
     * @return array|null 用户数据
     */
    public function findByUsername(string $username): ?array
    {
        return $this->userModel->findByUsername($username);
    }

    /**
     * 根据邮箱查找用户
     *
     * @param string $email 邮箱
     * @return array|null 用户数据
     */
    public function findByEmail(string $email): ?array
    {
        return $this->userModel->findByEmail($email);
    }

    /**
     * 获取用户关注列表
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 关注列表
     */
    public function getFollowing(int $userId, int $page = 1, int $limit = 20): array
    {
        return $this->userModel->getFollowing($userId, $page, $limit);
    }

    /**
     * 获取用户粉丝列表
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 粉丝列表
     */
    public function getFollowers(int $userId, int $page = 1, int $limit = 20): array
    {
        return $this->userModel->getFollowers($userId, $page, $limit);
    }

    /**
     * 获取用户动态
     *
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 动态列表
     */
    public function getTimeline(int $userId, int $page = 1, int $limit = 20): array
    {
        return $this->userModel->getTimeline($userId, $page, $limit);
    }

    /**
     * 更新用户信息
     *
     * @param int $id 用户ID
     * @param array $data 用户数据
     * @return bool 是否成功
     */
    public function update(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->userModel->update($id, $data);
    }

    /**
     * 删除用户
     *
     * @param int $id 用户ID
     * @return bool 是否成功
     */
    public function delete(int $id): bool
    {
        return $this->userModel->delete($id);
    }

    /**
     * 更新密码
     *
     * @param int $id 用户ID
     * @param string $oldPassword 旧密码（明文）
     * @param string $newPassword 新密码（明文）
     * @return bool 是否成功
     */
    public function updatePassword(int $id, string $oldPassword, string $newPassword): bool
    {
        $user = $this->userModel->findById($id);
        if (!$user) {
            return false;
        }
        if (!password_verify($oldPassword, $user['password'])) {
            return false;
        }
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        return $this->userModel->updatePassword($id, $hash);
    }

    /**
     * 重置密码（管理员/无需旧密码）
     *
     * @param int $id 用户ID
     * @param string $newPassword 新密码（明文）
     * @return bool 是否成功
     */
    public function resetPassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        return $this->userModel->updatePassword($id, $hash);
    }

    /**
     * 验证用户凭据
     *
     * @param string $username 用户名
     * @param string $password 密码（明文）
     * @return array|null 用户数据或null
     */
    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->userModel->findByUsername($username);
        if (!$user || !password_verify($password, $user['password'])) {
            return null;
        }
        return $user;
    }
}
