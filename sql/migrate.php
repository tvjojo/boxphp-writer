<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use BoxPHP\Database\PdoConnection;
use BoxPHP\Support\Environment;

Environment::load(dirname(__DIR__));
$pdo = PdoConnection::fromEnv()->getPdo();

function tableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $statement->execute([$table]);
    return (int)$statement->fetchColumn() > 0;
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $statement->execute([$table, $column]);
    return (int)$statement->fetchColumn() > 0;
}

function indexExists(PDO $pdo, string $table, string $index): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
    );
    $statement->execute([$table, $index]);
    return (int)$statement->fetchColumn() > 0;
}

function foreignKeyExists(PDO $pdo, string $table, string $constraint): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = ? AND constraint_type = ?'
    );
    $statement->execute([$table, $constraint, 'FOREIGN KEY']);
    return (int)$statement->fetchColumn() > 0;
}

function tableHasIndex(PDO $pdo, string $table, string $index): bool
{
    return indexExists($pdo, $table, $index);
}

function tableHasForeignKey(PDO $pdo, string $table, string $constraint): bool
{
    return foreignKeyExists($pdo, $table, $constraint);
}

function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!tableExists($pdo, $table)) {
        throw new RuntimeException("Required table does not exist: {$table}");
    }
    if (columnExists($pdo, $table, $column)) {
        echo "{$table}.{$column} already exists\n";
        return;
    }
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    echo "Added {$table}.{$column}\n";
}

function createTableIfMissing(PDO $pdo, string $table, string $definition): void
{
    if (tableExists($pdo, $table)) {
        echo "{$table} already exists\n";
        return;
    }
    $pdo->exec("CREATE TABLE `{$table}` {$definition}");
    echo "Created {$table}\n";
}

addColumnIfMissing(
    $pdo,
    'posts',
    'shared_post_id',
    "INT UNSIGNED DEFAULT NULL COMMENT '转发源帖子ID' AFTER `type`"
);
addColumnIfMissing(
    $pdo,
    'posts',
    'collection_id',
    "INT UNSIGNED DEFAULT NULL COMMENT '所属专辑ID' AFTER shared_post_id"
);

addColumnIfMissing(
    $pdo,
    'comments',
    'parent_id',
    "INT UNSIGNED DEFAULT NULL COMMENT '顶层评论为空，回复指向根评论' AFTER `user_id`"
);

if (!tableHasIndex($pdo, 'comments', 'idx_parent_id')) {
    $pdo->exec('ALTER TABLE `comments` ADD INDEX `idx_parent_id` (`parent_id`)');
    echo "Added comments.idx_parent_id\n";
}

if (!tableHasForeignKey($pdo, 'comments', 'fk_comments_parent_id')) {
    $pdo->exec(
        'ALTER TABLE `comments` ADD CONSTRAINT `fk_comments_parent_id`
         FOREIGN KEY (`parent_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE'
    );
    echo "Added comments.parent_id foreign key\n";
}

createTableIfMissing($pdo, 'post_shares', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL COMMENT '原始帖子ID',
    user_id INT UNSIGNED NOT NULL COMMENT '转发用户ID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_post_user_share (post_id, user_id),
    INDEX idx_post_id (post_id),
    INDEX idx_user_id (user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

if (!tableExists($pdo, 'notifications') || !columnExists($pdo, 'notifications', 'type')) {
    throw new RuntimeException('Required notifications.type column does not exist');
}
$pdo->exec("ALTER TABLE notifications MODIFY COLUMN type VARCHAR(30) NOT NULL COMMENT '通知类型: like, comment, follow, mention, system, post'");
echo "Changed notifications.type to VARCHAR\n";

createTableIfMissing($pdo, 'topics', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE COMMENT '话题名称（不含#）',
    description TEXT DEFAULT NULL,
    icon VARCHAR(255) DEFAULT NULL,
    posts_count INT UNSIGNED DEFAULT 0,
    followers_count INT UNSIGNED DEFAULT 0,
    is_trending TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_posts_count (posts_count),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

createTableIfMissing($pdo, 'post_topics', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    topic_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_post_topic (post_id, topic_id),
    INDEX idx_post_id (post_id),
    INDEX idx_topic_id (topic_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE
) ENGINE=InnoDB");

createTableIfMissing($pdo, 'post_mentions', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    mentioned_user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_post_mentioned_user (post_id, mentioned_user_id),
    INDEX idx_post_id (post_id),
    INDEX idx_mentioned_user_id (mentioned_user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (mentioned_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

createTableIfMissing($pdo, 'topic_follows', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    topic_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_topic (user_id, topic_id),
    INDEX idx_user_id (user_id),
    INDEX idx_topic_id (topic_id),
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

createTableIfMissing($pdo, 'collections', "(
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    posts_count INT UNSIGNED DEFAULT 0,
    is_public TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_is_public (is_public),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

echo "Migration complete!\n";
