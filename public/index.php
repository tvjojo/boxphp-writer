<?php
require __DIR__ . '/../vendor/autoload.php';

use BoxPHP\Database\PdoConnection;
use BoxPHP\Writer\Models\User;
use BoxPHP\Writer\Models\Post;
use BoxPHP\Writer\Models\Follow;
use BoxPHP\Writer\Models\Comment;
use BoxPHP\Writer\Models\Notification;
use BoxPHP\Writer\Models\Topic;
use BoxPHP\Writer\Models\Collection;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$ucPdo = new PdoConnection(
    'mysql:host=127.0.0.1;port=3306;dbname=boxphp_usercenter;charset=utf8mb4',
    'root', 'root'
);
$writerPdo = new PdoConnection(
    'mysql:host=127.0.0.1;port=3306;dbname=boxphp_writer;charset=utf8mb4',
    'root', 'root'
);

$pdo = $writerPdo; // default for existing model references

$userModel = new User($ucPdo);
$postModel = new Post($writerPdo);
$followModel = new Follow($writerPdo);
$commentModel = new Comment($writerPdo);
$notificationModel = new Notification($writerPdo);
$topicModel = new Topic($writerPdo);
$collectionModel = new Collection($writerPdo);

$jwtSecret = 'your-secret-key';

function json(mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function decodeJwt(string $token, string $secret): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $payload, $signature] = $parts;
    $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$payload", $secret, true)), '+/', '-_'), '=');
    if (!hash_equals($expected, $signature)) return null;
    $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
    if (!$data || !isset($data['exp']) || $data['exp'] < time()) return null;
    return $data;
}

function authUserId(): int {
    global $jwtSecret;
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) return 0;
    $payload = decodeJwt(trim($m[1]), $jwtSecret);
    return $payload ? (int)($payload['sub'] ?? 0) : 0;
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

function formatUser(array $user): array {
    return [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'displayName' => $user['nickname'] ?? $user['username'],
        'avatar' => $user['avatar'] ?? '',
        'bio' => $user['bio'] ?? '',
        'followersCount' => 0,
        'followingCount' => 0,
        'postsCount' => 0,
        'isFollowing' => false,
    ];
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$body = parseBody();

// === ROUTES ===

// GET /posts — timeline
if ($method === 'GET' && $path === '/posts') {
    $userId = authUserId();
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    if ($userId) {
        $posts = $postModel->getTimeline($userId, $page, $limit);
    } else {
        $offset = ($page - 1) * $limit;
        $raw = $pdo->fetchAll(
            "SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT ?, ?",
            [$offset, $limit]
        );
        $posts = [];
        foreach ($raw as $p) {
            $u = $ucPdo->fetch("SELECT username, nickname, avatar FROM users WHERE id = ?", [(int)$p['user_id']]);
            $p['username'] = $u ? ($u['nickname'] ?? $u['username']) : '';
            $p['avatar'] = $u['avatar'] ?? '';
            $posts[] = $p;
        }
    }
    $result = array_map(function ($p) use ($userId) {
        $liked = false;
        if ($userId) {
            $r = $pdo->fetch("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?", [$p['id'], $userId]);
            $liked = $r !== null;
        }
        return [
            'id' => (int)$p['id'],
            'content' => $p['content'],
            'images' => json_decode($p['images'] ?? '[]', true),
            'createdAt' => $p['created_at'],
            'likesCount' => (int)$p['likes_count'],
            'commentsCount' => (int)$p['comments_count'],
            'isLiked' => $liked,
            'user' => [
                'id' => (int)$p['user_id'],
                'username' => $p['username'] ?? '',
                'displayName' => $p['username'] ?? '',
                'avatar' => $p['avatar'] ?? '',
            ],
        ];
    }, $posts);
    json($result);
}

// GET /posts/explore
if ($method === 'GET' && $path === '/posts/explore') {
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    $posts = $postModel->getExplore($page, $limit);
    $result = array_map(function ($p) {
        $u = getUserBrief((int)$p['user_id']);
        return [
            'id' => (int)$p['id'],
            'content' => $p['content'],
            'images' => json_decode($p['images'] ?? '[]', true),
            'createdAt' => $p['created_at'],
            'likesCount' => (int)$p['likes_count'],
            'commentsCount' => (int)$p['comments_count'],
            'isLiked' => false,
            'user' => $u,
        ];
    }, $posts);
    json($result);
}

// POST /posts — create
if ($method === 'POST' && $path === '/posts') {
    $userId = authUserId();
    if (!$userId) {
        json(['error' => '未授权'], 401);
    }
    $content = trim($body['content'] ?? '');
    if (strlen($content) < 1) {
        json(['error' => '内容不能为空'], 422);
    }
    $images = $body['images'] ?? [];
    $postId = $postModel->create([
        'user_id' => $userId,
        'content' => $content,
        'images' => $images,
        'type' => !empty($images) ? 'image' : 'text',
    ]);
    // Extract topics
    $topicNames = Topic::extractTopics($content);
    foreach ($topicNames as $name) {
        $topicId = $topicModel->findOrCreate($name);
        $topicModel->attachToPost($postId, $topicId);
    }
    $u = getUserBrief($userId);
    json([
        'id' => (int)$postId,
        'content' => $post['content'],
        'images' => json_decode($post['images'] ?? '[]', true),
        'createdAt' => $post['created_at'],
        'likesCount' => 0,
        'commentsCount' => 0,
        'isLiked' => false,
        'user' => $u,
    ], 201);
}

// GET /posts/{id}
if ($method === 'GET' && preg_match('#^/posts/(\d+)$#', $path, $m)) {
    $post = $postModel->findById((int)$m[1]);
    if (!$post) {
        json(['error' => '帖子不存在'], 404);
    }
    $userId = authUserId();
    $liked = false;
    if ($userId) {
        $r = $pdo->fetch("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?", [$post['id'], $userId]);
        $liked = $r !== null;
    }
    $u = getUserBrief((int)$post['user_id']);
    json([
        'id' => (int)$post['id'],
        'content' => $post['content'],
        'images' => json_decode($post['images'] ?? '[]', true),
        'createdAt' => $post['created_at'],
        'likesCount' => (int)$post['likes_count'],
        'commentsCount' => (int)$post['comments_count'],
        'isLiked' => $liked,
        'user' => $u,
    ]);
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

// GET /posts/{id}/comments
if ($method === 'GET' && preg_match('#^/posts/(\d+)/comments$#', $path, $m)) {
    $comments = $commentModel->getByPostId((int)$m[1]);
    $result = array_map(function ($c) {
        $u = getUserBrief((int)$c['user_id']);
        return [
            'id' => (int)$c['id'],
            'content' => $c['content'],
            'createdAt' => $c['created_at'],
            'user' => $u,
        ];
    }, $comments);
    json($result);
}

// POST /posts/{id}/comments
if ($method === 'POST' && preg_match('#^/posts/(\d+)/comments$#', $path, $m)) {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $content = trim($body['content'] ?? '');
    if (strlen($content) < 1) { json(['error' => '评论不能为空'], 422); }
    $commentId = $commentModel->create([
        'post_id' => (int)$m[1],
        'user_id' => $userId,
        'content' => $content,
    ]);
    $postModel->db->execute("UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?", [(int)$m[1]]);
    $u = getUserBrief($userId);
    json([
        'id' => (int)$commentId,
        'content' => $content,
        'createdAt' => date('Y-m-d H:i:s'),
        'user' => $u,
    ], 201);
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
    json($user);
}

// GET /users/{username}/posts
if ($method === 'GET' && preg_match('#^/users/([^/]+)/posts$#', $path, $m)) {
    $username = urldecode($m[1]);
    $user = $userModel->findByUsername($username);
    if (!$user) { json([]); }
    $userId = (int)$user['id'];
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    $posts = $pdo->fetchAll(
        "SELECT * FROM posts WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ?, ?",
        [$userId, $offset, $limit]
    );
    $u = getUserBrief($userId);
    $result = array_map(function ($p) use ($userId, $u) {
        return [
            'id' => (int)$p['id'],
            'content' => $p['content'],
            'images' => json_decode($p['images'] ?? '[]', true),
            'createdAt' => $p['created_at'],
            'likesCount' => (int)$p['likes_count'],
            'commentsCount' => (int)$p['comments_count'],
            'isLiked' => false,
            'user' => $u,
        ];
    }, $posts);
    json($result);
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

// PUT /users/password — change password
if ($method === 'PUT' && $path === '/users/password') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    $oldPassword = $body['oldPassword'] ?? '';
    $newPassword = $body['newPassword'] ?? '';
    if (strlen($newPassword) < 4) { json(['error' => '新密码至少4位'], 422); }
    $user = $userModel->findById($userId);
    if (!password_verify($oldPassword, $user['password'])) {
        json(['error' => '原密码错误'], 403);
    }
    $ok = $userModel->updatePassword($userId, password_hash($newPassword, PASSWORD_BCRYPT));
    json(['success' => $ok]);
}

// GET /users/search?q=xxx
if ($method === 'GET' && $path === '/users/search') {
    $q = $_GET['q'] ?? '';
    if (strlen($q) < 1) { json([]); }
    $users = $ucPdo->fetchAll(
        "SELECT id, username, nickname, avatar, bio FROM users WHERE username LIKE ? OR nickname LIKE ? OR bio LIKE ? LIMIT 20",
        ["%{$q}%", "%{$q}%", "%{$q}%"]
    );
    $result = array_map(function ($u) {
        return [
            'id' => (int)$u['id'],
            'username' => $u['username'],
            'displayName' => $u['nickname'] ?? $u['username'],
            'avatar' => $u['avatar'] ?? '',
            'bio' => $u['bio'] ?? '',
            'followersCount' => 0,
            'followingCount' => 0,
            'postsCount' => 0,
            'isFollowing' => false,
        ];
    }, $users);
    json($result);
}

// POST /upload/image
if ($method === 'POST' && $path === '/upload/image') {
    $userId = authUserId();
    if (!$userId) { json(['error' => '未授权'], 401); }
    if (empty($_FILES['file'])) { json(['error' => '请选择文件'], 422); }
    $file = $_FILES['file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) { json(['error' => '不支持的格式'], 422); }
    if ($file['size'] > 10485760) { json(['error' => '文件过大'], 422); }
    $dir = __DIR__ . '/../storage/uploads';
    if (!is_dir($dir)) { mkdir($dir, 0755, true); }
    $filename = uniqid() . '.' . $ext;
    move_uploaded_file($file['tmp_name'], $dir . '/' . $filename);
    json(['url' => '/uploads/' . $filename], 201);
}

// GET /topics/trending
if ($method === 'GET' && $path === '/topics/trending') {
    $topics = $topicModel->getTrending(20);
    json($topics);
}

json(['error' => 'Not Found', 'path' => $path], 404);
