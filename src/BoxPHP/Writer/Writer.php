<?php
/**
 * BoxPHP Writer - 微写作平台主类
 *
 * @package BoxPHP\Writer
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer;

use BoxPHP\Writer\Services\PostService;
use BoxPHP\Writer\Services\UserService;
use BoxPHP\Writer\Services\FollowService;
use BoxPHP\Writer\Services\CommentService;
use BoxPHP\Writer\Services\UploadService;
use BoxPHP\Writer\Responses\JsonResponse;

class Writer
{
    /**
     * @var \BoxPHP\Writer\Services\PostService 帖子服务
     */
    public PostService $posts;

    /**
     * @var \BoxPHP\Writer\Services\UserService 用户服务
     */
    public UserService $users;

    /**
     * @var \BoxPHP\Writer\Services\FollowService 关注服务
     */
    public FollowService $follows;

    /**
     * @var \BoxPHP\Writer\Services\CommentService 评论服务
     */
    public CommentService $comments;

    /**
     * @var \BoxPHP\Writer\Services\UploadService 上传服务
     */
    public UploadService $uploads;

    /**
     * @var \BoxPHP\Writer\Responses\JsonResponse JSON响应
     */
    public JsonResponse $response;

    /**
     * Writer 类构造函数
     *
     * @param \BoxPHP\Writer\Services\PostService $postService 帖子服务
     * @param \BoxPHP\Writer\Services\UserService $userService 用户服务
     * @param \BoxPHP\Writer\Services\FollowService $followService 关注服务
     * @param \BoxPHP\Writer\Services\CommentService $commentService 评论服务
     * @param \BoxPHP\Writer\Services\UploadService $uploadService 上传服务
     * @param \BoxPHP\Writer\Responses\JsonResponse $jsonResponse JSON响应
     */
    public function __construct(
        PostService $postService,
        UserService $userService,
        FollowService $followService,
        CommentService $commentService,
        UploadService $uploadService,
        JsonResponse $jsonResponse
    ) {
        $this->posts = $postService;
        $this->users = $userService;
        $this->follows = $followService;
        $this->comments = $commentService;
        $this->uploads = $uploadService;
        $this->response = $jsonResponse;
    }
}