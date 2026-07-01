<?php
/**
 * BoxPHP Writer - 内容审核中间件
 *
 * @package BoxPHP\Writer\Middleware
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Middleware;

use BoxPHP\Middleware\MiddlewareInterface;

class ContentFilterMiddleware implements MiddlewareInterface
{
    /**
     * @var array 禁止词列表
     */
    private array $forbiddenWords = [
        '垃圾', '讨厌', '滚', '屌', '操', '傻逼',
        '政治', '敏感', '违规', '违法', '非法'
    ];

    /**
     * 中间件执行
     *
     * @param array $request 请求数据
     * @param callable $next 下一个中间件
     * @return mixed 中间件结果
     */
    public function handle(array $request, callable $next): mixed
    {
        // 获取请求内容
        $content = $request['body']['content'] ?? '';
        $type = $request['body']['type'] ?? 'text';

        // 检查内容是否需要审核
        if ($this->needContentReview($type, $content)) {
            // 执行内容审核
            $reviewResult = $this->reviewContent($content);
            if (!$reviewResult['passed']) {
                return $this->response()->error(400, '内容包含违规信息: ' . $reviewResult['reason']);
            }
        }

        return $next($request);
    }

    /**
     * 检查内容是否需要审核
     *
     * @param string $type 内容类型
     * @param string $content 内容
     * @return bool 是否需要审核
     */
    private function needContentReview(string $type, string $content): bool
    {
        // 所有类型的内容都需要审核
        if (!empty($content)) {
            // 检查内容长度
            if (strlen($content) > 10000) {
                // 长内容需要审核
                return true;
            }

            // 检查是否包含禁止词
            if ($this->containsForbiddenWords($content)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 检查内容是否包含禁止词
     *
     * @param string $content 内容
     * @return bool 是否包含禁止词
     */
    private function containsForbiddenWords(string $content): bool
    {
        foreach ($this->forbiddenWords as $word) {
            if (str_contains(strtolower($content), strtolower($word))) {
                return true;
            }
        }
        return false;
    }

    /**
     * 审核内容
     *
     * @param string $content 内容
     * @return array 审核结果
     */
    private function reviewContent(string $content): array
    {
        $forbiddenWords = [];
        foreach ($this->forbiddenWords as $word) {
            if (str_contains(strtolower($content), strtolower($word))) {
                $forbiddenWords[] = $word;
            }
        }

        if ($forbiddenWords) {
            return [
                'passed' => false,
                'reason' => '包含禁止词: ' . implode(', ', $forbiddenWords)
            ];
        }

        return [
            'passed' => true,
            'reason' => ''
        ];
    }

    /**
     * 返回响应助手
     *
     * @return \BoxPHP\Http\Message\HttpResponse HTTP响应
     */
    private function response(): \BoxPHP\Http\Message\HttpResponse
    {
        return \BoxPHP\Http\Message\HttpResponse::error(400);
    }
}