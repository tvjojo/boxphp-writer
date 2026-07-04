<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=boxphp_writer;charset=utf8mb4', 'root', 'root', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Posts: add shared_post_id
try {
    $pdo->query("SELECT shared_post_id FROM posts LIMIT 1");
    echo "shared_post_id column already exists\n";
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE posts ADD COLUMN shared_post_id INT UNSIGNED DEFAULT NULL COMMENT '转发源帖子ID' AFTER `type`");
    echo "Added shared_post_id column to posts\n";
}

// Posts: add collection_id
try {
    $pdo->query("SELECT collection_id FROM posts LIMIT 1");
    echo "collection_id column already exists\n";
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE posts ADD COLUMN collection_id INT UNSIGNED DEFAULT NULL COMMENT '所属专辑ID' AFTER shared_post_id");
    echo "Added collection_id column to posts\n";
}

// Post shares table
try {
    $pdo->query("SELECT id FROM post_shares LIMIT 1");
    echo "post_shares table already exists\n";
} catch (PDOException $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS post_shares (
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
    echo "Created post_shares table\n";
}

// Notifications type
try {
    $pdo->exec("ALTER TABLE notifications MODIFY COLUMN type VARCHAR(30) NOT NULL COMMENT '通知类型: like, comment, follow, mention, system, post'");
    echo "Changed notifications.type to VARCHAR\n";
} catch (PDOException $e) {
    echo "notifications.type already VARCHAR or error: " . $e->getMessage() . "\n";
}

// Topics table
try {
    $pdo->query("SELECT id FROM topics LIMIT 1");
    echo "topics table already exists\n";
} catch (PDOException $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS topics (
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
    echo "Created topics table\n";
}

// Post-topics junction table
try {
    $pdo->query("SELECT id FROM post_topics LIMIT 1");
    echo "post_topics table already exists\n";
} catch (PDOException $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS post_topics (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        post_id INT UNSIGNED NOT NULL,
        topic_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_post_topic (post_id, topic_id),
        INDEX idx_post_id (post_id),
        INDEX idx_topic_id (topic_id),
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "Created post_topics table\n";
}

// Topic follows table
try {
    $pdo->query("SELECT id FROM topic_follows LIMIT 1");
    echo "topic_follows table already exists\n";
} catch (PDOException $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS topic_follows (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        topic_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_user_topic (user_id, topic_id),
        INDEX idx_user_id (user_id),
        INDEX idx_topic_id (topic_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "Created topic_follows table\n";
}

// Collections table
try {
    $pdo->query("SELECT id FROM collections LIMIT 1");
    echo "collections table already exists\n";
} catch (PDOException $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS collections (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "Created collections table\n";
}

echo "Migration complete!\n";
