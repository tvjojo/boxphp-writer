<?php

namespace BoxPHP\Writer\Tests;

use BoxPHP\Database\PdoConnection;
use BoxPHP\Support\Environment;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected static ?PdoConnection $connection = null;

    protected static function getConnection(): PdoConnection
    {
        if (self::$connection === null) {
            self::$connection = PdoConnection::fromEnv();
        }
        return self::$connection;
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BOXPHP_TEST_MYSQL') !== '1') {
            self::markTestSkipped('Set BOXPHP_TEST_MYSQL=1 to opt in to database tests.');
        }

        Environment::load(dirname(__DIR__));
        $database = getenv('DB_DATABASE');
        if (!is_string($database) || preg_match('/(?:^|[_-])test(?:$|[_-])/i', $database) !== 1) {
            self::markTestSkipped('Database tests require a dedicated test database name.');
        }

        $this->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (self::$connection !== null) {
            $this->rollback();
        }
        parent::tearDown();
    }

    private function beginTransaction(): void
    {
        $pdo = self::getConnection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
        }
    }

    private function rollback(): void
    {
        $pdo = self::getConnection()->getPdo();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    protected function createTestUser(array $data = []): array
    {
        $defaults = [
            'username' => 'test_' . uniqid(),
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $data = array_merge($defaults, $data);

        $db = self::getConnection();
        $columns = ['username', 'email', 'password', 'status', 'created_at', 'updated_at'];
        $values = [$data['username'], $data['email'], $data['password'], $data['status'], $data['created_at'], $data['updated_at']];

        if (isset($data['bio'])) {
            $columns[] = 'bio';
            $values[] = $data['bio'];
        }
        if (isset($data['avatar'])) {
            $columns[] = 'avatar';
            $values[] = $data['avatar'];
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $db->execute(
            "INSERT INTO users (" . implode(', ', $columns) . ") VALUES ($placeholders)",
            $values
        );
        $id = (int)$db->lastInsertId();
        $data['id'] = $id;
        return $data;
    }

    protected function createTestPost(int $userId, array $data = []): array
    {
        $defaults = [
            'user_id' => $userId,
            'content' => 'Test post content ' . uniqid(),
            'type' => 'text',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'published_at' => date('Y-m-d H:i:s'),
        ];
        $data = array_merge($defaults, $data);

        $db = self::getConnection();
        $db->execute(
            "INSERT INTO posts (user_id, content, type, created_at, updated_at, published_at) VALUES (?, ?, ?, ?, ?, ?)",
            [$data['user_id'], $data['content'], $data['type'], $data['created_at'], $data['updated_at'], $data['published_at']]
        );
        $id = (int)$db->lastInsertId();
        $data['id'] = $id;
        return $data;
    }
}
