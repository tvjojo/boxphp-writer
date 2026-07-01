<?php
/**
 * BoxPHP Writer - 评论控制器
 *
 * @package BoxPHP\Writer\Controller
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Controller;

use BoxPHP\Writer\Services\CommentService;

class CommentController extends BaseController
{
    /**
     * @var \BoxPHP\Writer\Services\CommentService 评论服务
     */
    protected CommentService $commentService;

    /**
     * CommentController 构造函数
     */
    public function __construct(CommentService $commentService)
    {
        parent::__construct($commentService->response);
        $this->commentService = $commentService;
    }

    /**
     * 创建评论
     *
     * @param array $data 评论数据
     * @return array 创建结果
     */
    public function createComment(array $data): array
    {
        $commentId = $this->commentService->create($data);
        return $this->response->json(['id' => $commentId], 201);
    }

    /**
     * 根据帖子ID获取评论
     *
     * @param int $postId 帖子ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 评论列表
     */
    public function getComments(int $postId, int $page = 1, int $limit = 20): array
    {
        $comments = $this->commentService->getByPostId($postId, $page, $limit);
        return $this->response->json($comments);
    }

    /**
     * 删除评论
     *
     * @param int $id 评论ID
     * @param int $userId 用户ID
     * @return array 删除结果
     */
    public function deleteComment(int $id, int $userId): array
    {
        $result = $this->commentService->delete($id, $userId);
        if ($result) {
            return $this->response->json(['success' => true]);
        } else {
            return $this->response->json(['error' => '评论不存在或没有权限'], 404);
        }
    }
}