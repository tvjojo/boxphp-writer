<?php
/**
 * BoxPHP Writer - 控制器基类
 *
 * @package BoxPHP\Writer\Controller
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Controller;

use BoxPHP\Writer\Responses\JsonResponse;

class BaseController
{
    /**
     * @var \BoxPHP\Writer\Responses\JsonResponse JSON响应
     */
    protected JsonResponse $response;

    /**
     * BaseController 构造函数
     */
    public function __construct(JsonResponse $response)
    {
        $this->response = $response;
    }

    /**
     * 返回JSON响应
     *
     * @param mixed $data 数据
     * @param int $status 状态码
     * @param array $headers 头部信息
     * @return mixed JSON响应
     */
    protected function json(mixed $data, int $status = 200, array $headers = []): mixed
    {
        return $this->response->json($data, $status, $headers);
    }
}