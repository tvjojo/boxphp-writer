<?php
/**
 * BoxPHP Writer - 事件监听器
 *
 * @package BoxPHP\Writer\Events
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Events;

class EventListener
{
    /**
     * @var \BoxPHP\Writer\Events\EventHandler 事件处理器
     */
    protected EventHandler $eventHandler;

    /**
     * EventListener 构造函数
     */
    public function __construct(EventHandler $eventHandler)
    {
        $this->eventHandler = $eventHandler;
    }

    /**
     * 监听帖子创建事件
     *
     * @param array $data 事件数据
     */
    public function onPostCreated(array $data): void
    {
        $this->eventHandler->handlePostCreated($data);
    }

    /**
     * 监听帖子点赞事件
     *
     * @param array $data 事件数据
     */
    public function onPostLiked(array $data): void
    {
        $this->eventHandler->handlePostLiked($data);
    }

    /**
     * 监听帖子收藏事件
     *
     * @param array $data 事件数据
     */
    public function onPostCollected(array $data): void
    {
        $this->eventHandler->handlePostCollected($data);
    }

    /**
     * 监听用户关注事件
     *
     * @param array $data 事件数据
     */
    public function onUserFollow(array $data): void
    {
        $this->eventHandler->handleUserFollow($data);
    }
}