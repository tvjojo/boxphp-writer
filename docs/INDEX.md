# BoxPHP Writer - 微写作平台

## 应用功能

基于 BoxPHP 框架构建的微博式社交媒体平台，灵感来自 Twitter/微博。

- **内容发布**：文字状态（支持 Markdown）、图片分享、视频嵌入、富文本编辑
- **社交互动**：关注/粉丝系统、实时动态推送、评论回复、点赞收藏
- **多媒体支持**：图片上传与水印、视频封面提取、自动链接预览
- **安全与隐私**：内容审核、私密设置、垃圾过滤、安全会话
- **队列处理**：异步推送、延迟任务（BoxPHP Queue）

## 路由接口（由 `box` 设置脚本生成）

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | `/posts` | 发布状态 |
| GET | `/posts/{id}` | 获取单条状态 |
| DELETE | `/posts/{id}` | 删除状态 |
| GET | `/timeline` | 获取时间线 |
| GET | `/timeline/{userId}` | 指定用户时间线 |
| POST | `/follow/{userId}` | 关注用户 |
| DELETE | `/follow/{userId}` | 取消关注 |
| GET | `/followers` | 粉丝列表 |
| GET | `/following` | 关注列表 |
| POST | `/comments` | 发布评论 |
| GET | `/comments/{postId}` | 获取评论列表 |
| POST | `/upload` | 上传图片/视频 |

## 访问端口

| 模式 | 端口 | 启动方式 |
|------|------|----------|
| Workerman HTTP | 待分配（建议 **8090**） | `php index.php` |
| 开发调试 | - | 通过 gateway 路由 |

## 配置要点

运行 `php box setup` 后生成：

| 文件/项 | 关键内容 |
|---------|----------|
| `.env` | DB_CONNECTION、REDIS_HOST、UPLOAD_MAX_SIZE=10MB |
| `config/app.php` | name=Writer, debug, timezone |
| `config/database.php` | MySQL 连接、连接池 |
| `config/auth.php` | JWT 配置 | |
| `config/upload.php` | 允许类型、最大尺寸、水印设置 |
| `config/social.php` | 时间线缓存 TTL、关注上限 |
| `config/cache.php` | Redis 缓存配置 |

## 基本性能参数

| 指标 | 预期值 |
|------|--------|
| QPS（纯读） | 10,000-30,000（含 Redis 缓存） |
| QPS（写操作） | 3,000-8,000（含队列异步化） |
| 发布延迟 | < 50ms（同步），< 500ms（含推送队列） |
| 时间线加载 | < 20ms（缓存命中），< 100ms（DB 查询） |
| 单进程内存 | 30-60MB |
| 存储（MySQL） | 每 1000 万条帖文约 2-5GB |
| 存储（Redis） | 时间线缓存约 100-300MB/1000 万关注关系 |

## 协作机制

- **用户认证**：完全依赖 `boxphp-usercenter` 的 JWT Token
- **图像处理**：委托 `boxphp-images` 库处理上传图片（缩放、水印、格式转换）
- **多租户**：通过 `boxphp/tenant` 包实现租户隔离（数据表前缀/独立数据库）
- **队列**：通过 `boxphp/queue` 异步处理推送通知、数据分析
- **网关入口**：`boxphp-gateway:Rust(:8888)` → `/api/v1/writer/*` → `Writer(:8090)`
- **与 IM 的关系**：私信/实时通知通过 `workerman-im` 的 WebSocket 推送

## 数据模型

| 表 | 说明 |
|----|------|
| `users` | 用户信息（扩展 UserCenter） |
| `posts` | 帖文（content, images, video, tags） |
| `follows` | 关注关系（follower_id, following_id） |
| `comments` | 评论（post_id, user_id, content） |
| `likes` | 点赞（post_id, user_id） |

## 启动流程

```bash
composer install
php box setup       # 生成配置、迁移、路由
php index.php       # 启动 Workerman 服务器
```

> 完整 HTML 文档见 `docs/index.html`
