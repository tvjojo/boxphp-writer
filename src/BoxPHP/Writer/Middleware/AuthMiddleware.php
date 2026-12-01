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

use BoxPHP\Http\Message\HttpResponse;
use BoxPHP\Middleware\MiddlewareInterface;
use BoxPHP\Security\Jwt;
use BoxPHP\Writer\Models\User;

class AuthMiddleware implements MiddlewareInterface
{
    private array $exceptRoutes = ['/', '/users/{id}', '/posts/{id}', '/explore', '/search'];

    public function __construct(
        private string $jwtSecret,
        private User $userModel,
        private string $jwtIssuer = 'boxphp-usercenter',
        private string $jwtAudience = 'usercenter-clients'
    ) {
        if (strlen($this->jwtSecret) < 32) {
            throw new \InvalidArgumentException('JWT secret must be at least 32 bytes');
        }
        if (trim($this->jwtIssuer) === '' || trim($this->jwtAudience) === '') {
            throw new \InvalidArgumentException('JWT issuer and audience must not be empty');
        }
    }

    public function handle(array $request, callable $next): mixed
    {
        $path = $request['path'] ?? '';
        if ($this->isExceptRoute($path)) {
            return $next($request);
        }

        $headers = array_change_key_case($request['headers'] ?? [], CASE_LOWER);
        $authorization = $headers['authorization'] ?? '';
        if (!is_string($authorization)
            || !preg_match('/^Bearer\s+(\S+)$/iD', trim($authorization), $matches)) {
            return HttpResponse::error(401, '未提供有效的认证令牌');
        }

        $user = $this->validateToken($matches[1]);
        if (!$user) {
            return HttpResponse::error(401, '无效的认证令牌');
        }

        $request['user'] = $user;
        $request['user_id'] = (int)$user['id'];
        return $next($request);
    }

    private function isExceptRoute(string $path): bool
    {
        foreach ($this->exceptRoutes as $route) {
            $pattern = preg_quote($route, '#');
            $pattern = str_replace('\\{id\\}', '[^/]+', $pattern);
            if (preg_match('#^' . $pattern . '$#D', $path)) {
                return true;
            }
        }
        return false;
    }

    private function validateToken(string $token): ?array
    {
        $payload = Jwt::verify($token, $this->jwtSecret, $this->jwtIssuer, $this->jwtAudience);
        if ($payload === null) {
            return null;
        }

        $subject = $payload['sub'] ?? null;
        if (is_int($subject)) {
            $userId = $subject;
        } elseif (is_string($subject) && preg_match('/^[1-9][0-9]*$/D', $subject) === 1) {
            $userId = filter_var($subject, FILTER_VALIDATE_INT);
        } else {
            return null;
        }
        if ($userId === false || $userId <= 0) {
            return null;
        }

        $user = $this->userModel->findById($userId);
        return $user && ($user['status'] ?? '') === 'active' ? $user : null;
    }
}
