<?php
/**
 * BoxPHP Writer - 认证中间件
 *
 * @package BoxPHP\Writer\Middleware
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Middleware;

use BoxPHP\Middleware\MiddlewareInterface;

class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @var string 请求头中的认证字段
     */
    private string $authHeader = 'Authorization';

    /**
     * @var string 令牌类型
     */
    private string $tokenType = 'Bearer';

    /**
     * @var array 跳过认证的路由
     */
    private array $exceptRoutes = ['/', '/users/{id}', '/posts/{id}', '/explore', '/search'];

    /**
     * 中间件执行
     *
     * @param array $request 请求数据
     * @param callable $next 下一个中间件
     * @return mixed 中间件结果
     */
    public function handle(array $request, callable $next): mixed
    {
        // 检查是否为跳过路由
        $path = $request['path'] ?? '';
        if ($this->isExceptRoute($path)) {
            return $next($request);
        }

        // 获取认证信息
        $authHeader = $request['headers'][$this->authHeader] ?? '';
        if (empty($authHeader)) {
            return $this->response()->error(401, '未提供认证信息');
        }

        // 验证令牌格式
        if (!str_starts_with($authHeader, $this->tokenType . ' ')) {
            return $this->response()->error(401, '认证格式错误');
        }

        $token = substr($authHeader, strlen($this->tokenType) + 1);
        if (empty($token)) {
            return $this->response()->error(401, '令牌不能为空');
        }

        // 验证令牌
        $user = $this->validateToken($token);
        if (!$user) {
            return $this->response()->error(401, '无效的认证令牌');
        }

        // 将用户信息添加到请求中
        $request['user'] = $user;
        $request['user_id'] = $user['id'];

        return $next($request);
    }

    /**
     * 检查路由是否在跳过列表中
     *
     * @param string $path 路由路径
     * @return bool 是否跳过
     */
    private function isExceptRoute(string $path): bool
    {
        foreach ($this->exceptRoutes as $route) {
            if ($route === $path || str_contains($route, '{')) {
                // 简单的路由匹配
                $pattern = str_replace('{id}', '[^/]+', $route);
                if (preg_match('#^' . $pattern . '$#', $path)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * 验证令牌
     *
     * @param string $token 令牌
     * @return array|null 用户信息
     */
    private function validateToken(string $token): ?array
    {
        // 这里应该实现JWT令牌验证或其他认证方式
        // 由于需要集成BoxPHP用户中心，这里是一个简化实现
        // 实际应用中应该从数据库或Redis中验证令牌

        // 示例：从Redis中获取用户信息
        // $userData = $redis->get("token:{$token}");
        // if ($userData) {
        //     return json_decode($userData, true);
        // }

        // 临时：返回模拟用户
        if ($token === 'test_token_123') {
            return ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com'];
        }

        return null;
    }

    /**
     * 返回响应助手
     *
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    private function response(): \BoxPHP\Http\Message\HttpResponse
    {
        return \BoxPHP\Http\Message\HttpResponse::error(401);
    }
}