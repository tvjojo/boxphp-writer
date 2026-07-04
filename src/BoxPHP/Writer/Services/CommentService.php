<?php
/**
 * BoxPHP Writer - 评论服务
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

use BoxPHP\Writer\Models\Comment;

class CommentService extends BaseService
{
    /**
     * @var \BoxPHP\Writer\Models\Comment 评论模型
     */
    protected Comment $commentModel;

    /**
     * CommentService 构造函数
     */
    public function __construct(Comment $commentModel)
    {
        parent::__construct(
            $commentModel->db,
            $commentModel->redis ?? null,
            $commentModel->events ?? null
        );
        $this->commentModel = $commentModel;
    }

    /**
     * 创建评论
     *
     * @param array $data 评论数据
     * @return int 评论ID
     */
    public function create(array $data): int
    {
        $commentId = $this->commentModel->create($data);
        $this->emitEvent('comment.created', ['comment_id' => $commentId, 'data' => $data]);
        return $commentId;
    }

    /**
     * 根据帖子ID获取评论
     *
     * @param int $postId 帖子ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array 评论列表
     */
    public function getByPostId(int $postId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        $data = $this->commentModel->getByPostId($postId, $page, $limit);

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
     * 删除评论
     *
     * @param int $id 评论ID
     * @param int $userId 用户ID
     * @return bool 是否成功
     */
    public function delete(int $id, int $userId): bool
    {
        return $this->commentModel->deleteById($id, $userId);
    }
}