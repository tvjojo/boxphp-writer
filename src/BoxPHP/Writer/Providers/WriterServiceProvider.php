<?php
/**
 * BoxPHP Writer - 服务提供者
 *
 * @package BoxPHP\Writer\Providers
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Providers;

use BoxPHP\Writer\Services\PostService;
use BoxPHP\Writer\Services\UserService;
use BoxPHP\Writer\Services\FollowService;
use BoxPHP\Writer\Services\CommentService;
use BoxPHP\Writer\Services\UploadService;
use BoxPHP\Writer\Controller\PostController;
use BoxPHP\Writer\Controller\UserController;
use BoxPHP\Writer\Controller\FollowController;
use BoxPHP\Writer\Controller\CommentController;
use BoxPHP\Writer\Middleware\AuthMiddleware;
use BoxPHP\Writer\Middleware\ContentFilterMiddleware;
use BoxPHP\Writer\Events\EventListener;
use BoxPHP\Events\EventDispatcher;
use BoxPHP\Logger\LoggerInterface;
use Psr\Container\ContainerInterface;

class WriterServiceProvider
{
    /**
     * @var \Psr\Container\ContainerInterface PSR容器
     */
    protected ContainerInterface $container;

    /**
     * WriterServiceProvider 构造函数
     */
    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    /**
     * 注册服务
     *
     * @return void
     */
    public function register(): void
    {
        // 注册基础服务
        $this->registerBaseServices();

        // 注册业务服务
        $this->registerBusinessServices();

        // 注册控制器
        $this->registerControllers();

        // 注册中间件
        $this->registerMiddleware();

        // 注册事件监听器
        $this->registerEventListeners();
    }

    /**
     * 注册基础服务
     *
     * @return void
     */
    protected function registerBaseServices(): void
    {
        // 已经由BoxPHP核心框架提供
        // $this->container->bind('request', function () {
        //     return new \BoxPHP\Http\Message\HttpRequest();
        // });
    }

    /**
     * 注册业务服务
     *
     * @return void
     */
    protected function registerBusinessServices(): void
    {
        $this->container->singleton(PostService::class, function ($container) {
            return new PostService(
                $container->get('BoxPHP\\Writer\\Models\\Post'),
                $container->get('BoxPHP\\Writer\\Models\\User'),
                $container->get('BoxPHP\\Writer\\Models\\Follow')
            );
        });

        $this->container->singleton(UserService::class, function ($container) {
            return new UserService($container->get('BoxPHP\\Writer\\Models\\User'));
        });

        $this->container->singleton(FollowService::class, function ($container) {
            return new FollowService($container->get('BoxPHP\\Writer\\Models\\Follow'));
        });

        $this->container->singleton(CommentService::class, function ($container) {
            return new CommentService($container->get('BoxPHP\\Writer\\Models\\Comment'));
        });

        $this->container->singleton(UploadService::class, function ($container) {
            return new UploadService($container->get('BoxPHP\\Images\\ImageService'));
        });
    }

    /**
     * 注册控制器
     *
     * @return void
     */
    protected function registerControllers(): void
    {
        $this->container->singleton(PostController::class, function ($container) {
            return new PostController($container->get(PostService::class));
        });

        $this->container->singleton(UserController::class, function ($container) {
            return new UserController($container->get(UserService::class));
        });

        $this->container->singleton(FollowController::class, function ($container) {
            return new FollowController($container->get(FollowService::class));
        });

        $this->container->singleton(CommentController::class, function ($container) {
            return new CommentController($container->get(CommentService::class));
        });

        // 注册Writer主控制器
        $this->container->singleton(Writer::class, function ($container) {
            return new Writer(
                $container->get(PostService::class),
                $container->get(UserService::class),
                $container->get(FollowService::class),
                $container->get(CommentService::class),
                $container->get(UploadService::class),
                $container->get('BoxPHP\\Writer\\Responses\\JsonResponse')
            );
        });
    }

    /**
     * 注册中间件
     *
     * @return void
     */
    protected function registerMiddleware(): void
    {
        // 中间件应该由BoxPHP框架注册
        // $this->container->bind('middleware.auth', function ($container) {
        //     return new AuthMiddleware($container->get('BoxPHP\\Writer\\Responses\\JsonResponse'));
        // });

        // $this->container->bind('middleware.content_filter', function ($container) {
        //     return new ContentFilterMiddleware($container->get('BoxPHP\\Writer\\Responses\\JsonResponse'));
        // });
    }

    /**
     * 注册事件监听器
     *
     * @return void
     */
    protected function registerEventListeners(): void
    {
        $eventDispatcher = $this->container->get(EventDispatcher::class);
        $eventListener = $this->container->get(EventListener::class);

        $eventDispatcher->listen('post.created', [$eventListener, 'onPostCreated']);
        $eventDispatcher->listen('post.liked', [$eventListener, 'onPostLiked']);
        $eventDispatcher->listen('post.collected', [$eventListener, 'onPostCollected']);
        $eventDispatcher->listen('user.follow', [$eventListener, 'onUserFollow']);
    }
}