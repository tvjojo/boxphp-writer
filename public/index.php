<?php
require __DIR__ . '/../vendor/autoload.php';

use BoxPHP\Database\PdoConnection;
use BoxPHP\Security\Gate;
use BoxPHP\Security\Jwt;
use BoxPHP\Security\UploadValidator;
use BoxPHP\Support\Environment;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Models\Comment;
use BoxPHP\Writer\Models\Notification;
use BoxPHP\Writer\Models\Topic;
use BoxPHP\Writer\Models\Collection;
use BoxPHP\Writer\Models\Message as MessageModel;
use BoxPHP\Writer\DTO\PublicUser;
use BoxPHP\Writer\Security\ConversationAccess;
use BoxPHP\Writer\Services\MentionParser;

Environment::load(dirname(__DIR__));

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$ucPdo = PdoConnection::fromEnv('USER_CENTER_DB');
$writerPdo = PdoConnection::fromEnv('DB');

$pdo = $writerPdo; // default for existing model references

$userModel = new User($ucPdo);
$postModel = new Post($writerPdo);
$followModel = new Follow($writerPdo);
$commentModel = new Comment($writerPdo);
$notificationModel = new Notification($writerPdo);
$topicModel = new Topic($writerPdo);
$collectionModel = new Collection($writerPdo);
$messageModel = new MessageModel($writerPdo);
$conversationAccess = new ConversationAccess($messageModel);
$authorizationGate = new Gate();
$authorizationGate->define('post.delete', static fn(int $actorId, array $post): bool => $actorId > 0 && $actorId === (int)$post['user_id']);

// 不在代码中保留认证秘密；未配置时认证与内部管理均失败关闭。
$jwtSecret = getenv('JWT_SECRET') ?: '';
$jwtIssuer = getenv('JWT_ISSUER') ?: 'boxphp-usercenter';
$jwtAudience = getenv('JWT_AUDIENCE') ?: 'usercenter-clients';
$internalToken = getenv('INTERNAL_API_TOKEN') ?: '';

function json(mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function decodeJwt(string $token, string $secret): ?array {
    global $jwtIssuer, $jwtAudience;
    return Jwt::verify($token, $secret, $jwtIssuer, $jwtAudience);
}

function authUserId(): int {
    global $jwtSecret, $ucPdo;
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) return 0;
    $payload = decodeJwt(trim($m[1]), $jwtSecret);
    if (!$payload) return 0;

    $subject = $payload['sub'] ?? null;
    if (is_int($subject)) {
        $userId = $subject;
    } elseif (is_string($subject) && preg_match('/^[1-9][0-9]*$/D', $subject)) {
        $userId = filter_var($subject, FILTER_VALIDATE_INT);
    } else {
        return 0;
    }
    if ($userId === false || $userId <= 0) return 0;

    $user = $ucPdo->fetch('SELECT id, status FROM users WHERE id = ?', [$userId]);
    return $user && ($user['status'] ?? '') === 'active' ? (int)$user['id'] : 0;
}

function parseBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getUserBrief(int $id): array {
    global $ucPdo;
    $u = $ucPdo->fetch("SELECT id, username, nickname, avatar FROM users WHERE id = ?", [$id]);
    if (!$u) return ['id' => $id, 'username' => '', 'displayName' => '', 'avatar' => ''];
    return [
        'id' => (int)$u['id'],
        'username' => $u['username'],
        'displayName' => $u['nickname'] ?? $u['username'],
        'avatar' => $u['avatar'] ?? '',
    ];
}

function serializePost(array $post, int $viewerId = 0, bool $includeShared = true): array {
    global $pdo, $postModel;
    $images = $post['images'] ?? [];
    if (is_string($images)) {
        $images = json_decode($images, true);
    }
    $isLiked = false;
    $isCollected = false;
    if ($viewerId > 0) {
        $isLiked = $pdo->fetch(
            "SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?",
            [(int)$post['id'], $viewerId]
        ) !== null;
        $isCollected = $pdo->fetch(
            "SELECT id FROM post_collects WHERE post_id = ? AND user_id = ?",
            [(int)$post['id'], $viewerId]
        ) !== null;
    }
    $sharedPost = null;
    if ($includeShared && !empty($post['shared_post_id'])) {
        $shared = $postModel->findById((int)$post['shared_post_id']);
        if ($shared) {
            $sharedPost = serializePost($shared, $viewerId, false);
        }
    }
    return [
        'id' => (int)$post['id'],
        'content' => $post['content'],
        'images' => is_array($images) ? $images : [],
        'createdAt' => $post['created_at'],
        'likesCount' => (int)($post['likes_count'] ?? 0),
        'commentsCount' => (int)($post['comments_count'] ?? 0),
        'isLiked' => $isLiked,
        'isCollected' => $isCollected,
        'user' => getUserBrief((int)$post['user_id']),
        'sharedPost' => $sharedPost,
    ];
}

function paginationParams(int $default = 20, int $max = 50): array {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min($max, max(1, (int)($_GET['limit'] ?? $default)));
    return [$page, $limit];
}

function serializePublicUser(int $userId, int $viewerId = 0): ?array {
    global $ucPdo, $pdo, $followModel;
    $user = $ucPdo->fetch(
        "SELECT id, username, nickname, avatar, bio FROM users WHERE id = ?",
        [$userId]
    );
    if (!$user) {
        return null;
    }
    $posts = $pdo->fetch(
        "SELECT COUNT(*) as cnt FROM posts WHERE user_id = ? AND deleted_at IS NULL",
        [$userId]
    );
    $user['followersCount'] = $followModel->countFollowers($userId);
    $user['followingCount'] = $followModel->countFollowing($userId);
    $user['postsCount'] = (int)($posts['cnt'] ?? 0);
    $user['isFollowing'] = $viewerId > 0 && $followModel->isFollowing($viewerId, $userId);
    return PublicUser::fromRecord($user);
}

function storeUploadedImage(array $file, string $directory, int $maxSize): array {
    $validated = UploadValidator::validateUploadedFile($file, $maxSize, UploadValidator::imageMimeTypes());
    if (!$validated['valid']) {
        json(['error' => $validated['error']], 422);
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        json(['error' => '无法创建上传目录'], 500);
    }

    $ext = $validated['extension'];
    $filename = 'image_' . bin2hex(random_bytes(16)) . '.' . $ext;
    $target = $directory . '/' . $filename;
    if (!move_uploaded_file($validated['path'], $target)) {
        json(['error' => '文件保存失败'], 500);
    }

    return [
        'filename' => $filename,
        'original_name' => is_string($file['name'] ?? null) ? basename($file['name']) : '',
        'extension' => $ext,
        'path' => $target,
        'size' => $validated['size'],
    ];
}

function resolveMentionedUserIds(string $content, int $authorId): array {
    global $ucPdo, $writerPdo;
    $author = $ucPdo->fetch("SELECT username FROM users WHERE id = ?", [$authorId]);
    $usernames = MentionParser::extractUsernames($content, (string)($author['username'] ?? ''));
    if (!$usernames) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($usernames), '?'));
    $rows = $ucPdo->fetchAll(
        "SELECT id FROM users WHERE status = 'active' AND username IN ({$placeholders})",
        $usernames
    );
    $ids = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));
    $ids = array_filter($ids, static fn(int $id): bool => $id > 0 && $id !== $authorId);
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $writerRows = $writerPdo->fetchAll(
        "SELECT id FROM users WHERE id IN ({$placeholders})",
        $ids
    );
    return array_map('intval', array_column($writerRows, 'id'));
}

function recordPostMentions(\PDO $connection, int $postId, array $mentionIds, int $authorId): void {
    $mentionStatement = $connection->prepare(
        "INSERT IGNORE INTO post_mentions (post_id, mentioned_user_id, created_at) VALUES (?, ?, NOW())"
    );
    $notificationStatement = $connection->prepare(
        "INSERT INTO notifications (user_id, from_user_id, type, post_id, content, is_read, created_at)
         VALUES (?, ?, 'mention', ?, '在动态中提到了你', 0, NOW())"
    );
    foreach ($mentionIds as $mentionedUserId) {
        $mentionedUserId = (int)$mentionedUserId;
        if ($mentionedUserId <= 0 || $mentionedUserId === $authorId) {
            continue;
        }
        $mentionStatement->execute([$postId, $mentionedUserId]);
        if ($mentionStatement->rowCount() > 0) {
            $notificationStatement->execute([$mentionedUserId, $authorId, $postId]);
        }
    }
}

function escapeLikePattern(string $value): string {
    return '%' . addcslashes($value, '%_\\\\') . '%';
}

function serializeComment(array $comment): array {
    return [
        'id' => (int)$comment['id'],
        'postId' => (int)$comment['post_id'],
        'parentId' => $comment['parent_id'] === null ? null : (int)$comment['parent_id'],
        'content' => $comment['content'],
        'createdAt' => $comment['created_at'],
        'user' => getUserBrief((int)$comment['user_id']),
    ];
}

function formatUser(array $user): array {
    return PublicUser::fromRecord($user);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$body = parseBody();

// === ROUTES ===

// === HEALTH PROBES ===
if ($method === 'GET' && $path === '/healthz') {
    json(['status' => 'ok', 'probe' => 'liveness', 'application' => 'boxphp-writer', 'version' => '1.0.0']);
}

if ($method === 'GET' && $path === '/readyz') {
    json(['status' => 'ok', 'probe' => 'readiness', 'application' => 'boxphp-writer', 'version' => '1.0.0']);
}

if ($method === 'GET' && $path === '/health') {
    $database = ['name' => 'database', 'status' => 'down'];
    try {
        $row = $writerPdo->fetch('SELECT 1 AS healthy') ?? [];
        $database['status'] = (int)($row['healthy'] ?? 0) === 1 ? 'up' : 'down';
    } catch (Throwable) {
        $database['detail'] = '数据库检查失败';
    }
    $healthy = $database['status'] === 'up';
    json([
        'status' => $healthy ? 'ok' : 'degraded',
        'probe' => 'health',
        'application' => 'boxphp-writer',
        'version' => '1.0.0',
        'checks' => [$database],
    ], $healthy ? 200 : 503);
}

// GET /openapi.json
if ($method === 'GET' && $path === '/openapi.json') {
    json([
        'openapi' => '3.1.0',
        'info' => ['title' => 'BoxPHP Writer API', 'version' => '1.0.0'],
        'servers' => [['url' => '/']],
        'paths' => [
            '/posts' => ['get' => ['summary' => '获取关注时间线', 'security' => [['bearerAuth' => []]]], 'post' => ['summary' => '创建动态', 'security' => [['bearerAuth' => []]]]],
            '/posts/explore' => ['get' => ['summary' => '获取推荐动态']],
            '/posts/{id}' => ['get' => ['summary' => '获取动态'], 'delete' => ['summary' => '删除动态', 'security' => [['bearerAuth' => []]]]],
            '/posts/{id}/repost' => ['post' => ['summary' => '转发动态', 'security' => [['bearerAuth' => []]]]],
            '/posts/{id}/collect' => ['post' => ['summary' => '收藏动态', 'security' => [['bearerAuth' => []]]], 'delete' => ['summary' => '取消收藏', 'security' => [['bearerAuth' => []]]]],
            '/bookmarks' => ['get' => ['summary' => '获取收藏列表', 'security' => [['bearerAuth' => []]]]],
            '/comments/{id}/replies' => ['post' => ['summary' => '回复评论', 'security' => [['bearerAuth' => []]]]],
            '/search' => ['get' => ['summary' => '搜索帖子和用户']],
            '/users/suggestions' => ['get' => ['summary' => '获取推荐用户']],
            '/users/{id}/followers' => ['get' => ['summary' => '获取粉丝列表']],
            '/users/{id}/following' => ['get' => ['summary' => '获取关注列表']],
        ],
        'components' => ['securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']]],
    ]);
}

// GET /posts — timeline
if ($method === 'GET' && $path === '/posts') {
    $userId = authUserId();
    [$page, $limit] = paginationParams();
    $rawPosts = $userId
        ? $postModel->getTimeline($userId, $page, $limit)
        : $pdo->fetchAll(
            "SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT ?, ?",
            [($page - 1) * $limit, $limit]
        );
    json(array_map(fn($p) => serializePost($p, $userId), $rawPosts));
}

// GET /posts/explore
if ($method === 'GET' && $path === '/posts/explore') {
    $userId = authUserId();
    [$page, $limit] = paginationParams();
    $posts = $postModel->getExplore($page, $limit);
    json(array_map(fn($p) => serializePost($p, $userId), $posts));
}

// POST /posts — create
if ($method === 'POST' && $path === '/posts') {
    $userId = authUserId();
    if (!$userId) {
        json(['error' => '未授权'], 401);
    }
    $content = $body['content'] ?? '';
    if (!is_string($content)) {
        json(['error' => '内容格式不正确'], 422);
    }
    $content = trim($content);
    if (strlen($content) < 1 || strlen($content) > 5000) {
        json(['error' => '内容长度必须在1到5000字节之间'], 422);
    }
    $images = $body['images'] ?? [];
    if (!is_array($images) || !array_is_list($images) || count($images) > 9) {
        json(['error' => '图片必须为最多9个URL的数组'], 422);
    }
    foreach ($images as $image) {
        $isLocalUpload = is_string($image)
            && strlen($image) <= 2048
            && str_starts_with($image, '/uploads/')
            && !str_contains($image, "\0");
        $scheme = is_string($image) ? strtolower((string)parse_url($image, PHP_URL_SCHEME)) : '';
        $isRemoteImage = is_string($image)
            && strlen($image) <= 2048
            && filter_var($image, FILTER_VALIDATE_URL) !== false
            && in_array($scheme, ['http', 'https'], true);
        if (!$isLocalUpload && !$isRemoteImage) {
            json(['error' => '图片必须为有效的URL'], 422);
        }
    }
    $topicNames = Topic::extractTopics($content);
    $mentionIds = resolveMentionedUserIds($content, $userId);

    $connection = $writerPdo->getPdo();
    $connection->beginTransaction();
    try {
        $postId = $postModel->create([
            'user_id' => $userId,
            'content' => $content,
            'images' => $images,
            'type' => !empty($images) ? 'image' : 'text',
        ]);
        foreach ($topicNames as $name) {
            $topicId = $topicModel->findOrCreate($name);
            $topicModel->attachToPost($postId, $topicId);
        }
        recordPostMentions($connection, (int)$postId, $mentionIds, $userId);
        $connection->commit();
    } catch (\Throwable $e) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        json(['error' => '创建失败'], 500);
    }

    $post = $postModel->findById((int)$postId);
    if (!$post) {
        json(['error' => '创建失败'], 500);
    }
    json(serializePost($post, $userId), 201);
}

// GET /posts/{id}
if ($method === 'GET' && preg_match('#^/posts/(\d+)$#', $path, $m)) {
    $post = $postModel->findById((int)$m[1]);
    if (!$post) {
        json(['error' => '帖子不存在'], 404);
    }
    $userId = authUserId();
    json(serializePost($post, $userId));
}

// POST /posts/{id}/like
if ($method === 'POST' && preg_match('#^/posts/(\d+)/like$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $postModel->like((int)$m[1], $userId);
    if ($ok) {
        json(['success' => true], 201);
    } else {
        json(['error' => '已经点过赞了'], 400);
    }
}

// DELETE /posts/{id}/like
if ($method === 'DELETE' && preg_match('#^/posts/(\d+)/like$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $postModel->unlike((int)$m[1], $userId);
    json(['success' => $ok]);
}

// POST /posts/{id}/collect
if ($method === 'POST' && preg_match('#^/posts/(\d+)/collect$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $post = $postModel->findById((int)$m[1]);
    if (!$post) { json(['error' => '帖子不存在'], 404); }
    $ok = $postModel->collect((int)$m[1], $userId);
    if ($ok && (int)$post['user_id'] !== $userId) {
        $connection = $writerPdo->getPdo();
        $statement = $connection->prepare(
            "INSERT INTO notifications (user_id, from_user_id, type, post_id, content, is_read, created_at)
             VALUES (?, ?, 'collect', ?, '收藏了你的动态', 0, NOW())"
        );
        $statement->execute([(int)$post['user_id'], $userId, (int)$post['id']]);
    }
    json(['success' => $ok], $ok ? 201 : 409);
}

// DELETE /posts/{id}/collect
if ($method === 'DELETE' && preg_match('#^/posts/(\d+)/collect$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $postModel->uncollect((int)$m[1], $userId);
    json(['success' => $ok], $ok ? 200 : 404);
}

// GET /bookmarks — collected posts
if ($method === 'GET' && $path === '/bookmarks') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    [$page, $limit] = paginationParams();
    $offset = ($page - 1) * $limit;
    $rows = $pdo->fetchAll(
        "SELECT p.* FROM post_collects c
         INNER JOIN posts p ON p.id = c.post_id
         WHERE c.user_id = ? AND p.deleted_at IS NULL
         ORDER BY c.created_at DESC, c.id DESC
         LIMIT ?, ?",
        [$userId, $offset, $limit]
    );
    json(array_map(fn(array $post): array => serializePost($post, $userId), $rows));
}

// GET /posts/{id}/comments
if ($method === 'GET' && preg_match('#^/posts/(\d+)/comments$#', $path, $m)) {
    [$page, $limit] = paginationParams();
    $comments = $commentModel->getThread((int)$m[1], $page, $limit);
    $result = array_map(function (array $comment): array {
        $serialized = serializeComment($comment);
        $serialized['replies'] = array_map('serializeComment', $comment['replies'] ?? []);
        return $serialized;
    }, $comments);
    json($result);
}

// POST /posts/{id}/comments
if ($method === 'POST' && preg_match('#^/posts/(\d+)/comments$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $post = $postModel->findById((int)$m[1]);
    if (!$post) { json(['error' => '帖子不存在'], 404); }
    $content = trim($body['content'] ?? '');
    if (!is_string($content) || strlen($content) < 1 || strlen($content) > 5000) {
        json(['error' => '评论长度必须在1到5000字节之间'], 422);
    }
    $commentId = $commentModel->create([
        'post_id' => (int)$post['id'],
        'user_id' => $userId,
        'parent_id' => null,
        'content' => $content,
    ]);
    $comment = $commentModel->findById((int)$commentId);
    if (!$comment) { json(['error' => '评论创建失败'], 500); }

    if ((int)$post['user_id'] !== $userId) {
        $pdo->execute(
            "INSERT INTO notifications (user_id, from_user_id, type, post_id, content, is_read, created_at)
             VALUES (?, ?, 'comment', ?, ?, 0, NOW())",
            [(int)$post['user_id'], $userId, (int)$post['id'], mb_substr($content, 0, 100)]
        );
    }

    json(serializeComment($comment), 201);
}

// POST /comments/{id}/replies
if ($method === 'POST' && preg_match('#^/comments/(\d+)/replies$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $parent = $commentModel->findById((int)$m[1]);
    if (!$parent) { json(['error' => '评论不存在'], 404); }
    $rootId = $parent['parent_id'] === null ? (int)$parent['id'] : (int)$parent['parent_id'];
    $content = trim($body['content'] ?? '');
    if (!is_string($content) || strlen($content) < 1 || strlen($content) > 5000) {
        json(['error' => '回复长度必须在1到5000字节之间'], 422);
    }

    $commentId = $commentModel->create([
        'post_id' => (int)$parent['post_id'],
        'user_id' => $userId,
        'parent_id' => $rootId,
        'content' => $content,
    ]);
    $comment = $commentModel->findById((int)$commentId);
    if (!$comment) { json(['error' => '回复创建失败'], 500); }

    if ((int)$parent['user_id'] !== $userId) {
        $pdo->execute(
            "INSERT INTO notifications (user_id, from_user_id, type, post_id, content, is_read, created_at)
             VALUES (?, ?, 'comment', ?, ?, 0, NOW())",
            [(int)$parent['user_id'], $userId, (int)$parent['post_id'], mb_substr($content, 0, 100)]
        );
    }

    json(serializeComment($comment), 201);
}

// DELETE /comments/{id}
if ($method === 'DELETE' && preg_match('#^/comments/(\d+)$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $commentModel->deleteById((int)$m[1], $userId);
    json(['success' => $ok], $ok ? 200 : 404);
}

// GET /users/suggestions — recommended users to follow (must be before /{username})
if ($method === 'GET' && $path === '/users/suggestions') {
    $currentUserId = authUserId();
    $limit = min(10, max(1, (int)($_GET['limit'] ?? 5)));
    $exclude = $currentUserId ? [$currentUserId] : [];
    if ($currentUserId) {
        $following = $followModel->getFollowing($currentUserId);
        foreach ($following as $f) {
            $exclude[] = (int)$f['followee_id'];
        }
    }
    $exclude = array_values(array_unique($exclude));
    $placeholders = !empty($exclude) ? implode(',', array_fill(0, count($exclude), '?')) : '0';
    $params = $exclude;
    $sql = "SELECT id, username, nickname, avatar, bio FROM users WHERE id NOT IN ($placeholders) ORDER BY updated_at DESC, id DESC LIMIT ?";
    $params[] = $limit;
    $suggestions = $ucPdo->fetchAll($sql, $params);
    $result = [];
    foreach ($suggestions as $u) {
        $user = serializePublicUser((int)$u['id'], $currentUserId);
        if ($user) {
            $user['isFollowing'] = false;
            $result[] = $user;
        }
    }
    json($result);
}

// GET /users/{username}
if ($method === 'GET' && preg_match('#^/users/([^/]+)$#', $path, $m)) {
    $username = urldecode($m[1]);
    $user = $userModel->findByUsername($username);
    if (!$user) { json(['error' => '用户不存在'], 404); }
    $followers = count($followModel->getFollowers((int)$user['id']));
    $following = count($followModel->getFollowing((int)$user['id']));
    $posts = $pdo->fetch("SELECT COUNT(*) as cnt FROM posts WHERE user_id = ? AND deleted_at IS NULL", [(int)$user['id']]);
    $isFollowing = false;
    $userId = authUserId();
    if ($userId) {
        $isFollowing = $followModel->isFollowing($userId, (int)$user['id']);
    }
    $user['followersCount'] = $followers;
    $user['followingCount'] = $following;
    $user['postsCount'] = (int)($posts['cnt'] ?? 0);
    $user['isFollowing'] = $isFollowing;
    $user['displayName'] = $user['nickname'] ?? $user['username'];
    json(PublicUser::fromRecord($user));
}

// GET /users/{username}/posts
if ($method === 'GET' && preg_match('#^/users/([^/]+)/posts$#', $path, $m)) {
    $username = urldecode($m[1]);
    $user = $userModel->findByUsername($username);
    if (!$user) { json([]); }
    $userId = (int)$user['id'];
    $viewerId = authUserId();
    [$page, $limit] = paginationParams();
    $posts = $pdo->fetchAll(
        "SELECT * FROM posts WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ?, ?",
        [$userId, ($page - 1) * $limit, $limit]
    );
    json(array_map(fn($p) => serializePost($p, $viewerId), $posts));
}

// POST /users/{id}/follow
if ($method === 'POST' && preg_match('#^/users/(\d+)/follow$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $followModel->create($userId, (int)$m[1]);
    json(['success' => $ok], 201);
}

// DELETE /users/{id}/follow
if ($method === 'DELETE' && preg_match('#^/users/(\d+)/follow$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $ok = $followModel->unfollow($userId, (int)$m[1]);
    json(['success' => $ok]);
}

// PUT /users/profile — update displayName/bio
if ($method === 'PUT' && $path === '/users/profile') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $displayName = trim($body['displayName'] ?? '');
    $bio = trim($body['bio'] ?? '');
    $updates = ['updated_at' => date('Y-m-d H:i:s')];
    if ($displayName !== '') { $updates['nickname'] = $displayName; }
    if ($bio !== '') { $updates['bio'] = $bio; }
    $ok = $userModel->update($userId, $updates);
    $user = $userModel->findById($userId);
    json([
        'success' => $ok,
        'user' => formatUser($user),
    ]);
}

// POST /users/avatar — upload avatar
if ($method === 'POST' && $path === '/users/avatar') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    if (empty($_FILES['file'])) { json(['error' => '请选择文件'], 422); }
    $dir = __DIR__ . '/uploads/avatars';
    $stored = storeUploadedImage($_FILES['file'], $dir, 5242880);
    $filename = $stored['filename'];
    $ext = $stored['extension'];
    $thumbnail = 'avatar_' . $userId . '_' . bin2hex(random_bytes(16)) . '_thumb.' . $ext;
    // Generate thumbnail (80x80)
    try {
        $src = $dir . '/' . $filename;
        $dst = $dir . '/' . $thumbnail;
        [$w, $h] = getimagesize($src);
        $size = min($w, $h);
        $tw = 80; $th = 80;
        $thumb = imagecreatetruecolor($tw, $th);
        switch ($ext) {
            case 'jpg': case 'jpeg': $srcImg = imagecreatefromjpeg($src); break;
            case 'png': $srcImg = imagecreatefrompng($src); break;
            case 'gif': $srcImg = imagecreatefromgif($src); break;
            case 'webp': $srcImg = imagecreatefromwebp($src); break;
            default: $srcImg = null;
        }
        if ($srcImg) {
            imagecopyresampled($thumb, $srcImg, 0, 0, ($w - $size) / 2, ($h - $size) / 2, $tw, $th, $size, $size);
            switch ($ext) {
                case 'jpg': case 'jpeg': imagejpeg($thumb, $dst, 85); break;
                case 'png': imagepng($thumb, $dst, 6); break;
                case 'gif': imagegif($thumb, $dst); break;
                case 'webp': imagewebp($thumb, $dst, 85); break;
            }
            imagedestroy($thumb); imagedestroy($srcImg);
        }
    } catch (\Throwable $e) {
        // fallback: use original as thumbnail
        $thumbnail = $filename;
    }
    $avatarUrl = '/uploads/avatars/' . $thumbnail;
    // Update avatar in usercenter DB
    $ucPdo->execute("UPDATE users SET avatar = ?, updated_at = NOW() WHERE id = ?", [$avatarUrl, $userId]);
    json(['url' => $avatarUrl, 'success' => true], 200);
}

// PUT /users/password — change password
if ($method === 'PUT' && $path === '/users/password') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $oldPassword = $body['oldPassword'] ?? '';
    $newPassword = $body['newPassword'] ?? '';
    if (!is_string($oldPassword) || !is_string($newPassword) || strlen($newPassword) < 8) {
        json(['error' => '新密码至少8位'], 422);
    }
    $user = $userModel->findById($userId);
    if (!$user || !password_verify($oldPassword, $user['password'])) {
        json(['error' => '原密码错误'], 403);
    }

    $connection = $ucPdo->getPdo();
    $connection->beginTransaction();
    try {
        $ok = $userModel->updatePassword($userId, password_hash($newPassword, PASSWORD_BCRYPT));
        if (!$ok) {
            throw new \RuntimeException('Password update failed');
        }
        $ucPdo->execute(
            'UPDATE refresh_tokens SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL',
            [$userId]
        );
        $connection->commit();
    } catch (\Throwable $e) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        json(['error' => '密码更新失败，请确认数据库迁移已应用'], 500);
    }
    json(['success' => true]);
}

// GET /users/search?q=xxx
if ($method === 'GET' && $path === '/users/search') {
    $q = $_GET['q'] ?? '';
    if (strlen($q) < 1) { json([]); }
    $users = $ucPdo->fetchAll(
        "SELECT id, username, nickname, avatar, bio FROM users
         WHERE (username LIKE ? ESCAPE '\\\\' OR nickname LIKE ? ESCAPE '\\\\' OR bio LIKE ? ESCAPE '\\\\')
           AND status = 'active'
         ORDER BY updated_at DESC, id DESC
         LIMIT 20",
        [escapeLikePattern($q), escapeLikePattern($q), escapeLikePattern($q)]
    );
    $result = array_map(function ($u) {
        return PublicUser::fromRecord($u);
    }, $users);
    json($result);
}

// GET /search?q=xxx&type=all|posts|users
if ($method === 'GET' && $path === '/search') {
    $q = trim((string)($_GET['q'] ?? ''));
    $type = (string)($_GET['type'] ?? 'all');
    if (!in_array($type, ['all', 'posts', 'users'], true)) {
        json(['error' => '搜索类型无效'], 422);
    }
    [$page, $limit] = paginationParams();
    if ($q === '' || mb_strlen($q) > 100) {
        json(['posts' => [], 'users' => []]);
    }

    $viewerId = authUserId();
    $posts = [];
    $users = [];

    if ($type === 'all' || $type === 'posts') {
        $offset = ($page - 1) * $limit;
        $rows = $pdo->fetchAll(
            "SELECT * FROM posts
             WHERE content LIKE ? ESCAPE '\\\\' AND deleted_at IS NULL
             ORDER BY created_at DESC, id DESC
             LIMIT ?, ?",
            [escapeLikePattern($q), $offset, $limit]
        );
        $posts = array_map(fn(array $post): array => serializePost($post, $viewerId), $rows);
    }

    if ($type === 'all' || $type === 'users') {
        $rows = $ucPdo->fetchAll(
            "SELECT id FROM users
             WHERE (username LIKE ? ESCAPE '\\\\' OR nickname LIKE ? ESCAPE '\\\\' OR bio LIKE ? ESCAPE '\\\\')
               AND status = 'active'
             ORDER BY updated_at DESC, id DESC
             LIMIT 20",
            [escapeLikePattern($q), escapeLikePattern($q), escapeLikePattern($q)]
        );
        foreach ($rows as $row) {
            $user = serializePublicUser((int)$row['id'], $viewerId);
            if ($user) {
                $users[] = $user;
            }
        }
    }

    json(['posts' => $posts, 'users' => $users]);
}

// POST /upload/image
if ($method === 'POST' && $path === '/upload/image') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    if (empty($_FILES['file'])) { json(['error' => '请选择文件'], 422); }
    $dir = __DIR__ . '/uploads';
    $stored = storeUploadedImage($_FILES['file'], $dir, 10485760);
    $filename = $stored['filename'];
    // Save file record
    try {
        $writerPdo->execute(
            "INSERT INTO file_records (user_id, filename, original_name, filepath, filesize, mime_type) VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $filename, $stored['original_name'], '/uploads/' . $filename, $stored['size'], mime_content_type($stored['path']) ?: 'image/unknown']
        );
    } catch (\Exception $e) {
        // non-critical
    }
    json(['url' => '/uploads/' . $filename], 201);
}

// GET /topics/trending
if ($method === 'GET' && $path === '/topics/trending') {
    $topics = $topicModel->getTrending(20);
    json($topics);
}

// DELETE /posts/{id} — owner soft-delete
if ($method === 'DELETE' && preg_match('#^/posts/(\d+)$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $post = $postModel->findById((int)$m[1]);
    if (!$post) { json(['error' => '帖子不存在'], 404); }
    try {
        $authorizationGate->authorize($userId, 'post.delete', [$post]);
    } catch (\RuntimeException) {
        json(['error' => '无权删除'], 403);
    }
    $pdo->execute("UPDATE posts SET deleted_at = NOW() WHERE id = ? AND user_id = ?", [(int)$m[1], $userId]);
    json(['success' => true]);
}

// POST /posts/{id}/repost — repost/share
if ($method === 'POST' && preg_match('#^/posts/(\d+)/repost$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $orig = $postModel->findById((int)$m[1]);
    if (!$orig) { json(['error' => '帖子不存在'], 404); }
    $content = $body['content'] ?? '';
    if (!is_string($content) || strlen($content) > 5000) {
        json(['error' => '转发评论格式不正确'], 422);
    }
    $content = trim($content);
    $mentionIds = resolveMentionedUserIds($content, $userId);
    $postId = $postModel->repost((int)$m[1], $userId, $content ?: '转发动态');
    if ($postId === null) {
        json(['error' => '已经转发过了'], 409);
    }
    if ($mentionIds) {
        $connection = $writerPdo->getPdo();
        $connection->beginTransaction();
        try {
            recordPostMentions($connection, (int)$postId, $mentionIds, $userId);
            $connection->commit();
        } catch (\Throwable $e) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        }
    }
    $post = $postModel->findById($postId);
    if (!$post) {
        json(['error' => '转发失败'], 500);
    }
    json(serializePost($post, $userId), 201);
}

// GET /notifications — list notifications
if ($method === 'GET' && $path === '/notifications') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $notifications = $notificationModel->getByUserId($userId, $page, $limit);
    $result = array_map(function ($n) {
        $fromUser = null;
        if ($n['from_user_id']) {
            $fromUser = getUserBrief((int)$n['from_user_id']);
        }
        return [
            'id' => (int)$n['id'],
            'type' => $n['type'],
            'content' => $n['content'],
            'postId' => $n['post_id'] ? (int)$n['post_id'] : null,
            'isRead' => (bool)$n['is_read'],
            'createdAt' => $n['created_at'],
            'fromUser' => $fromUser,
        ];
    }, $notifications);
    json($result);
}

// GET /notifications/unread-count
if ($method === 'GET' && $path === '/notifications/unread-count') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $count = $notificationModel->getUnreadCount($userId);
    json(['count' => $count]);
}

// POST /notifications/{id}/read
if ($method === 'POST' && preg_match('#^/notifications/(\d+)/read$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $notificationModel->markAsRead((int)$m[1], $userId);
    json(['success' => true]);
}

// POST /notifications/read-all
if ($method === 'POST' && $path === '/notifications/read-all') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $notificationModel->markAllAsRead($userId);
    json(['success' => true]);
}

// GET /topics/{name} — topic detail with posts
if ($method === 'GET' && preg_match('#^/topics/([^/]+)/posts$#', $path, $m)) {
    $name = urldecode($m[1]);
    $topic = $topicModel->findByName($name);
    if (!$topic) { json(['error' => '话题不存在'], 404); }
    $viewerId = authUserId();
    [$page, $limit] = paginationParams();
    $postIds = $topicModel->getPostIds((int)$topic['id'], $page, $limit);
    $posts = [];
    foreach ($postIds as $row) {
        $p = $postModel->findById((int)$row['post_id']);
        if ($p && !$p['deleted_at']) {
            $posts[] = serializePost($p, $viewerId);
        }
    }
    json(['topic' => $topic, 'posts' => $posts]);
}

// GET /users/{id}/followers and /users/{id}/following
if ($method === 'GET' && preg_match('#^/users/(\d+)/(followers|following)$#', $path, $m)) {
    $targetUserId = (int)$m[1];
    if (!$userModel->findById($targetUserId)) {
        json(['error' => '用户不存在'], 404);
    }
    $viewerId = authUserId();
    [$page, $limit] = paginationParams();
    $isFollowers = $m[2] === 'followers';
    $relations = $isFollowers
        ? $followModel->getFollowersPaginated($targetUserId, $page, $limit)
        : $followModel->getFollowingPaginated($targetUserId, $page, $limit);
    $total = $isFollowers
        ? $followModel->countFollowers($targetUserId)
        : $followModel->countFollowing($targetUserId);
    $users = [];
    foreach ($relations as $relation) {
        $userId = (int)($relation[$isFollowers ? 'follower_id' : 'followee_id'] ?? 0);
        $user = serializePublicUser($userId, $viewerId);
        if ($user) {
            $users[] = $user;
        }
    }
    json([
        'data' => $users,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'last_page' => max(1, (int)ceil($total / $limit)),
        ],
    ]);
}

// === MESSAGING ROUTES ===

// GET /conversations — list conversations with relationship grouping
if ($method === 'GET' && $path === '/conversations') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $raw = $messageModel->getConversationsForUser($userId);
    $result = [];
    foreach ($raw as $conv) {
        $otherUser = getUserBrief((int)$conv['participant_id']);
        $isFollower = $followModel->isFollowing((int)$conv['participant_id'], $userId);
        $isFollowing = $followModel->isFollowing($userId, (int)$conv['participant_id']);
        if ($isFollower && $isFollowing) {
            $relation = 'mutual';
        } elseif ($isFollowing) {
            $relation = 'following';
        } else {
            $relation = 'follower';
        }
        $result[] = [
            'id' => (int)$conv['id'],
            'otherUser' => $otherUser,
            'lastMessage' => $conv['last_message'] ?? '',
            'lastMessageAt' => $conv['last_message_at'] ?? $conv['updated_at'],
            'unreadCount' => (int)$conv['unread_count'],
            'relation' => $relation,
        ];
    }
    json($result);
}

// GET /conversations/unread-count
if ($method === 'GET' && $path === '/conversations/unread-count') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $count = $messageModel->getUnreadCount($userId);
    json(['count' => $count]);
}

// POST /conversations — find or create conversation with another user
if ($method === 'POST' && $path === '/conversations') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $otherId = (int)($body['userId'] ?? 0);
    if (!$otherId || $otherId === $userId) { json(['error' => '无效用户'], 422); }
    $convId = $messageModel->findOrCreateConversation($userId, $otherId);
    $otherUser = getUserBrief($otherId);
    json(['id' => $convId, 'otherUser' => $otherUser], 201);
}

// GET /conversations/{id}/messages
if ($method === 'GET' && preg_match('#^/conversations/(\d+)/messages$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $convId = (int)$m[1];
    try {
        $conversationAccess->requireMember($convId, $userId);
    } catch (DomainException $e) {
        json(['error' => '会话不可用'], 404);
    }
    $page = (int)($_GET['page'] ?? 1);
    $messages = $messageModel->getMessages($convId, $page);
    $messageModel->markRead($convId, $userId);
    $result = array_map(function ($msg) {
        $sender = getUserBrief((int)$msg['sender_id']);
        return [
            'id' => (int)$msg['id'],
            'senderId' => (int)$msg['sender_id'],
            'sender' => $sender,
            'content' => $msg['content'],
            'createdAt' => $msg['created_at'],
        ];
    }, $messages);
    json($result);
}

// POST /conversations/{id}/messages — send a message
if ($method === 'POST' && preg_match('#^/conversations/(\d+)/messages$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $convId = (int)$m[1];
    try {
        $conversationAccess->requireMember($convId, $userId);
    } catch (DomainException $e) {
        json(['error' => '会话不可用'], 404);
    }
    $content = trim($body['content'] ?? '');
    if (strlen($content) < 1) { json(['error' => '消息不能为空'], 422); }
    $msgId = $messageModel->sendMessage($convId, $userId, $content);
    // Create notification for the other participant
    $participants = $writerPdo->fetchAll(
        "SELECT user_id FROM conversation_participants WHERE conversation_id = ? AND user_id != ?",
        [$convId, $userId]
    );
    foreach ($participants as $p) {
        $notificationModel->create([
            'user_id' => (int)$p['user_id'],
            'from_user_id' => $userId,
            'type' => 'message',
            'post_id' => null,
            'content' => mb_substr($content, 0, 100),
            'is_read' => 0,
        ]);
    }
    $sender = getUserBrief($userId);
    json([
        'id' => (int)$msgId,
        'senderId' => $userId,
        'sender' => $sender,
        'content' => $content,
        'createdAt' => date('Y-m-d H:i:s'),
    ], 201);
}

// === ADMIN ROUTES (Internal API) ===

function checkInternalToken(): void {
    global $internalToken;
    $token = $_SERVER['HTTP_X_INTERNAL_TOKEN'] ?? '';
    if ($internalToken === '' || strlen($internalToken) < 32 || !hash_equals($internalToken, $token)) {
        json(['error' => '内部令牌无效'], 403);
    }
}

// GET /admin/posts
if ($method === 'GET' && $path === '/admin/posts') {
    checkInternalToken();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $total = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM posts WHERE deleted_at IS NULL")['cnt'] ?? 0);
    $rows = $pdo->fetchAll(
        "SELECT id, user_id, content, type, likes_count, comments_count, created_at, updated_at, deleted_at FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT ?, ?",
        [$offset, $limit]
    );
    $items = array_map(function ($r) use ($ucPdo) {
        $u = $ucPdo->fetch("SELECT username, nickname, avatar FROM users WHERE id = ?", [(int)$r['user_id']]);
        $r['username'] = $u['username'] ?? '';
        $r['nickname'] = $u['nickname'] ?? '';
        return $r;
    }, $rows);
    json(['items' => $items, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// DELETE /admin/posts/{id}
if ($method === 'DELETE' && preg_match('#^/admin/posts/(\d+)$#', $path, $m)) {
    checkInternalToken();
    $postId = (int)$m[1];
    $pdo->execute("UPDATE posts SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL", [$postId]);
    json(['success' => true]);
}

// GET /admin/comments
if ($method === 'GET' && $path === '/admin/comments') {
    checkInternalToken();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $total = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM comments")['cnt'] ?? 0);
    $rows = $pdo->fetchAll(
        "SELECT c.id, c.post_id, c.user_id, c.content, c.created_at 
         FROM comments c ORDER BY c.created_at DESC LIMIT ?, ?",
        [$offset, $limit]
    );
    $items = array_map(function ($r) use ($ucPdo) {
        $u = $ucPdo->fetch("SELECT username, nickname, avatar FROM users WHERE id = ?", [(int)$r['user_id']]);
        $r['username'] = $u['username'] ?? '';
        $r['nickname'] = $u['nickname'] ?? '';
        return $r;
    }, $rows);
    json(['items' => $items, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// DELETE /admin/comments/{id}
if ($method === 'DELETE' && preg_match('#^/admin/comments/(\d+)$#', $path, $m)) {
    checkInternalToken();
    $pdo->execute("DELETE FROM comments WHERE id = ?", [(int)$m[1]]);
    json(['success' => true]);
}

// GET /admin/topics
if ($method === 'GET' && $path === '/admin/topics') {
    checkInternalToken();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $total = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM topics")['cnt'] ?? 0);
    $rows = $pdo->fetchAll(
        "SELECT * FROM topics ORDER BY created_at DESC LIMIT ?, ?",
        [$offset, $limit]
    );
    json(['items' => $rows, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// DELETE /admin/topics/{id}
if ($method === 'DELETE' && preg_match('#^/admin/topics/(\d+)$#', $path, $m)) {
    checkInternalToken();
    $pdo->execute("DELETE FROM topics WHERE id = ?", [(int)$m[1]]);
    json(['success' => true]);
}

// GET /admin/files
if ($method === 'GET' && $path === '/admin/files') {
    checkInternalToken();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $total = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM file_records")['cnt'] ?? 0);
    $rows = $pdo->fetchAll(
        "SELECT fr.* FROM file_records fr ORDER BY fr.created_at DESC LIMIT ?, ?",
        [$offset, $limit]
    );
    json(['items' => $rows, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// GET /admin/stats
if ($method === 'GET' && $path === '/admin/stats') {
    checkInternalToken();
    $totalPosts = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM posts WHERE deleted_at IS NULL")['cnt'] ?? 0);
    $totalComments = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM comments")['cnt'] ?? 0);
    $totalTopics = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM topics")['cnt'] ?? 0);
    $totalFiles = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM file_records")['cnt'] ?? 0);
    $totalLikes = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM post_likes")['cnt'] ?? 0);
    $postToday = (int)($pdo->fetch("SELECT COUNT(*) as cnt FROM posts WHERE deleted_at IS NULL AND DATE(created_at) = CURDATE()")['cnt'] ?? 0);
    json([
        'totalPosts' => $totalPosts,
        'totalComments' => $totalComments,
        'totalTopics' => $totalTopics,
        'totalFiles' => $totalFiles,
        'totalLikes' => $totalLikes,
        'postToday' => $postToday,
    ]);
}

json(['error' => 'Not Found', 'path' => $path], 404);
