<?php
/**
 * BoxPHP Writer - 初始化命令
 *
 * @package BoxPHP\Writer\Console\Commands
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Console\Commands;

class SetupCommand
{
    /**
     * 执行初始化
     *
     * @return void
     */
    public function execute(): void
    {
        echo "BoxPHP Writer - 微写作平台初始化\n";
        echo "==============================\n\n";

        // 检查必要目录
        $directories = [
            'storage/uploads',
            'storage/avatars',
            'storage/videos',
            'storage/cache',
            'logs',
            'tmp'
        ];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
                echo "✅ 创建目录: $directory\n";
            }
        }

        // 检查数据库文件
        if (!file_exists('database/migrations/0001_01_01_000000_create_users_table.php')) {
            $usersMigration = $this->getUsersMigration();
            file_put_contents('database/migrations/0001_01_01_000000_create_users_table.php', $usersMigration);
            echo "✅ 创建用户表迁移文件\n";
        }

        if (!file_exists('database/migrations/0002_01_01_000000_create_posts_table.php')) {
            $postsMigration = $this->getPostsMigration();
            file_put_contents('database/migrations/0002_01_01_000000_create_posts_table.php', $postsMigration);
            echo "✅ 创建帖子表迁移文件\n";
        }

        // 检查路由文件
        if (!file_exists('routes/web.php')) {
            $webRoutes = $this->getWebRoutes();
            file_put_contents('routes/web.php', $webRoutes);
            echo "✅ 创建路由文件\n";
        }

        // 检查配置文件
        $this->createConfigFiles();

        // 检查环境文件
        if (!file_exists('.env')) {
            $envContent = $this->getEnvContent();
            file_put_contents('.env', $envContent);
            echo "✅ 创建环境文件 .env\n";
        }

        echo "\n🎉 BoxPHP Writer 初始化完成！\n";
        echo "\n接下来步骤:\n";
        echo "1. 运行: composer install\n";
        echo "2. 初始化数据库: php box migrate\n";
        echo "3. 启动服务: ./box serve\n";
        echo "4. 访问: http://localhost:2026\n";
    }

    /**
     * 获取用户表迁移内容
     *
     * @return string 迁移内容
     */
    private function getUsersMigration(): string
    {
        return "<?php\nuse BoxPHP\\Database\\BaseMigration;\n\nclass CreateUsersTable extends BaseMigration {\n    public function up(): void {\n        \$this->schema()->createTable('users', function (\$table) {\n            \$table->id();\n            \$table->string('username')->unique();\n            \$table->string('email')->unique();\n            \$table->string('password');\n            \$table->string('avatar')->nullable();\n            \$table->string('bio')->nullable();\n            \$table->string('status')->default('active');\n            \$table->timestamp('last_login_at')->nullable();\n            \$table->timestamps();\n        });\n\n        \$this->schema()->createTable('follows', function (\$table) {\n            \$table->id();\n            \$table->unsignedBigInteger('follower_id');\n            \$table->unsignedBigInteger('followee_id');\n            \$table->timestamps();\n\n            \$table->foreign('follower_id')->references('id')->on('users')->onDelete('cascade');\n            \$table->foreign('followee_id')->references('id')->on('users')->onDelete('cascade');\n\n            \$table->unique(['follower_id', 'followee_id']);\n        });\n    }\n\n    public function down(): void {\n        \$this->schema()->dropIfExists('follows');\n        \$this->schema()->dropIfExists('users');\n    }\n}
";
    }

    /**
     * 获取帖子表迁移内容
     *
     * @return string 迁移内容
     */
    private function getPostsMigration(): string
    {
        return "<?php\nuse BoxPHP\\Database\\BaseMigration;\n\nclass CreatePostsTable extends BaseMigration {\n    public function up(): void {\n        \$this->schema()->createTable('posts', function (\$table) {\n            \$table->id();\n            \$table->unsignedBigInteger('user_id');\n            \$table->text('content');\n            \$table->enum('type', ['text', 'image', 'video', 'mixed']);\n            \$table->integer('likes_count')->default(0);\n            \$table->integer('comments_count')->default(0);\n            \$table->integer('shares_count')->default(0);\n            \$table->timestamp('published_at')->nullable();\n            \$table->timestamp('deleted_at')->nullable();\n            \$table->timestamps();\n\n            \$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');\n        });\n\n        \$this->schema()->createTable('comments', function (\$table) {\n            \$table->id();\n            \$table->unsignedBigInteger('post_id');\n            \$table->unsignedBigInteger('user_id');\n            \$table->text('content');\n            \$table->timestamps();\n\n            \$table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');\n            \$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');\n        });\n    }\n\n    public function down(): void {\n        \$this->schema()->dropIfExists('comments');\n        \$this->schema()->dropIfExists('posts');\n    }\n}
";
    }

    /**
     * 获取Web路由内容
     *
     * @return string 路由内容
     */
    private function getWebRoutes(): string
    {
        return "<?php\n/** @var \\BoxPHP\\Server\\HttpServer \$server */\n\$server = \$serverRef;\n\n\$server->get('/', function (\$request) {\n    return HttpResponse::json(['name' => 'BoxPHP Writer', 'version' => '1.0.0', 'description' => '微写作与社交媒体平台']);\n});\n\n\$server->get('/posts/{id}', function (\$request) {\n    \$id = \$request['params']['id'];\n    return HttpResponse::json(['id' => (int)\$id, 'content' => '示例帖子内容']);\n});\n\n\$server->post('/posts', function (\$request) {\n    \$content = \$request['body']['content'] ?? '';\n    \$images = \$request['body']['images'] ?? [];\n\n    return HttpResponse::json([\n        'id' => 1,\n        'content' => \$content,\n        'images' => \$images,\n        'created_at' => date('Y-m-d H:i:s'),\n        'user' => ['id' => 1, 'name' => '示例用户']\n    ], 201);\n});\n\n\$server->get('/users/{id}/timeline', function (\$request) {\n    \$userId = \$request['params']['id'];\n    \$page = \$request['input']['page'] ?? 1;\n\n    return HttpResponse::json([\n        'user_id' => (int)\$userId,\n        'posts' => [],\n        'page' => 1,\n        'has_more' => false\n    ]);\n});\n\n\$server->get('/users/{id}/follow', function (\$request) {\n    \$userId = \$request['params']['id'];\n    \$followerId = \$request['body']['follower_id'] ?? 0;\n\n    return HttpResponse::json([\n        'followed' => true,\n        'follower_id' => (int)\$followerId,\n        'followee_id' => (int)\$userId\n    ], 201);\n});\n";
    }

    /**
     * 创建配置文件
     *
     * @return void
     */
    private function createConfigFiles(): void
    {
        $configDir = 'config';
        if (!is_dir($configDir)) {
            mkdir($configDir, 0755, true);
        }

        $configFiles = [
            'app.php' => "<?php\nreturn [\n    'name' => 'BoxPHP Writer',\n    'debug' => true,\n    'timezone' => 'Asia/Shanghai',\n    'locale' => 'zh-CN',\n    'url' => 'http://localhost:8080',\n    'language' => 'zh-CN',\n];\n",
            'database.php' => "<?php\nreturn [\n    'driver' => 'mysql',\n    'host' => env('DB_HOST'),\n    'port' => env('DB_PORT'),\n    'database' => env('DB_DATABASE'),\n    'username' => env('DB_USERNAME'),\n    'password' => env('DB_PASSWORD'),\n    'charset' => 'utf8mb4',\n    'collation' => 'utf8mb4_unicode_ci',\n    'prefix' => '',\n    'pool_max_size' => 10,\n];\n",
            'auth.php' => "<?php\nreturn [\n    'driver' => 'jwt',\n    'jwt_secret' => env('JWT_SECRET'),\n    'jwt_ttl' => 3600,\n    'cookie' => [\n        'secure' => false,\n        'httponly' => true,\n        'samesite' => 'lax',\n    ],\n];\n",
            'upload.php' => "<?php\nreturn [\n    'max_size' => env('UPLOAD_MAX_SIZE'),\n    'allowed_extensions' => explode(',', env('UPLOAD_ALLOWED_EXTENSIONS')),\n    'storage_path' => 'storage/uploads',\n    'avatar_path' => 'storage/avatars',\n    'video_path' => 'storage/videos',\n    'optimize_images' => true,\n    'watermark_enabled' => false,\n];\n",
            'social.php' => "<?php\nreturn [\n    'enable_follow' => true,\n    'enable_comment' => true,\n    'enable_like' => true,\n    'enable_collect' => true,\n    'max_post_images' => 9,\n    'max_post_length' => 5000,\n    'min_post_length' => 1,\n    'content_filter' => env('ENABLE_CONTENT_FILTER', true),\n];\n",
            'cache.php' => "<?php\nreturn [\n    'driver' => 'redis',\n    'default_ttl' => 3600,\n    'cache_prefix' => 'boxphp_writer:',\n    'enable_memcached' => false,\n];\n",
        ];

        foreach ($configFiles as $file => $content) {
            $fullPath = $configDir . '/' . $file;
            if (!file_exists($fullPath)) {
                file_put_contents($fullPath, $content);
                echo "✅ 创建配置文件: $file\n";
            }
        }
    }

    /**
     * 获取.env文件内容
     *
     * @return string .env内容
     */
    private function getEnvContent(): string
    {
        return "# BoxPHP Writer 环境配置\n" .
               "APP_NAME=BoxPHP Writer\n" .
               "APP_ENV=development\n" .
               "APP_DEBUG=true\n" .
               "APP_URL=http://localhost:8080\n\n" .
               "# UserCenter 数据库配置\n" .
               "USER_CENTER_DB_HOST=127.0.0.1\n" .
               "USER_CENTER_DB_PORT=3306\n" .
               "USER_CENTER_DB_DATABASE=boxphp_usercenter\n" .
               "USER_CENTER_DB_USERNAME=\n" .
               "USER_CENTER_DB_PASSWORD=\n\n" .
               "# Writer 数据库配置\n" .
               "DB_HOST=127.0.0.1\n" .
               "DB_PORT=3306\n" .
               "DB_DATABASE=boxphp_writer\n" .
               "DB_USERNAME=\n" .
               "DB_PASSWORD=\n\n" .
               "# Redis配置\n" .
               "REDIS_HOST=127.0.0.1\n" .
               "REDIS_PORT=6379\n\n" .
               "# 上传配置\n" .
               "UPLOAD_MAX_SIZE=10485760\n" .
               "UPLOAD_ALLOWED_EXTENSIONS=jpg,jpeg,png,gif,webp,mp4,avi\n\n" .
               "# 安全配置\n" .
               "SESSION_SECRET=" . bin2hex(random_bytes(32)) . "\n" .
               "CSRF_SECRET=" . bin2hex(random_bytes(32)) . "\n" .
               "JWT_SECRET=" . bin2hex(random_bytes(32)) . "\n" .
               "JWT_ISSUER=boxphp-usercenter\n" .
               "JWT_AUDIENCE=usercenter-clients\n" .
               "INTERNAL_API_TOKEN=" . bin2hex(random_bytes(32)) . "\n" .
               "JWT_TTL=3600\n\n" .
               "# 内容审核\n" .
               "ENABLE_CONTENT_FILTER=true\n";
    }
}