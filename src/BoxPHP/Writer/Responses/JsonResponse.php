<?php
/**
 * BoxPHP Writer - JSON响应
 *
 * @package BoxPHP\Writer\Responses
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Responses;

use BoxPHP\Http\Message\HttpResponse;

class JsonResponse
{
    /**
     * 返回JSON响应
     *
     * @param mixed $data 数据
     * @param int $status 状态码
     * @param array $headers 头部信息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function json(mixed $data, int $status = 200, array $headers = []): HttpResponse
    {
        return HttpResponse::json($data, $status);
    }

    /**
     * 返回成功响应
     *
     * @param mixed $data 数据
     * @param string $message 消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function success(mixed $data = null, string $message = '操作成功'): HttpResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
        return $this->json($response, 200);
    }

    /**
     * 返回错误响应
     *
     * @param int $code 错误码
     * @param string $message 错误消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function error(int $code, string $message = '操作失败'): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message,
            'code' => $code
        ], $code);
    }

    /**
     * 返回验证错误响应
     *
     * @param array $errors 错误信息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function validationError(array $errors): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => '参数验证失败',
            'errors' => $errors
        ], 422);
    }

    /**
     * 返回未授权响应
     *
     * @param string $message 消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function unauthorized(string $message = '未授权'): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message
        ], 401);
    }

    /**
     * 返回Forbidden响应
     *
     * @param string $message 消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function forbidden(string $message = '禁止访问'): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message
        ], 403);
    }

    /**
     * 返回NotFound响应
     *
     * @param string $message 消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function notFound(string $message = '资源不存在'): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message
        ], 404);
    }

    /**
     * 返回服务器错误响应
     *
     * @param string $message 消息
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    public function serverError(string $message = '服务器错误'): HttpResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message
        ], 500);
    }
}