<?php

namespace BoxPHP\Writer\Models;

class Message extends BaseModel
{
    public function findOrCreateConversation(int $user1Id, int $user2Id): int
    {
        $sql = "SELECT cp1.conversation_id
                FROM conversation_participants cp1
                JOIN conversation_participants cp2 ON cp1.conversation_id = cp2.conversation_id
                WHERE cp1.user_id = ? AND cp2.user_id = ?";
        $row = $this->db->fetch($sql, [$user1Id, $user2Id]);
        if ($row) {
            return (int)$row['conversation_id'];
        }
        $this->db->execute("INSERT INTO conversations (created_at, updated_at) VALUES (NOW(), NOW())");
        $convId = (int)$this->db->lastInsertId();
        $this->db->execute("INSERT INTO conversation_participants (conversation_id, user_id, last_read_at, created_at) VALUES (?, ?, NOW(), NOW())", [$convId, $user1Id]);
        $this->db->execute("INSERT INTO conversation_participants (conversation_id, user_id, last_read_at, created_at) VALUES (?, ?, NULL, NOW())", [$convId, $user2Id]);
        return $convId;
    }

    public function getConversationsForUser(int $userId): array
    {
        $sql = "SELECT c.id, c.updated_at,
                       cp.user_id as participant_id,
                       cp.last_read_at,
                       (SELECT content FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
                       (SELECT created_at FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message_at,
                       (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND created_at > COALESCE(cp.last_read_at, '1970-01-01')) as unread_count
                FROM conversations c
                JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id != ?
                JOIN conversation_participants cp_me ON cp_me.conversation_id = c.id AND cp_me.user_id = ?
                ORDER BY c.updated_at DESC";
        return $this->db->fetchAll($sql, [$userId, $userId]);
    }

    public function isMember(int $conversationId, int $userId): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        return $this->db->fetch(
            "SELECT 1 FROM conversation_participants WHERE conversation_id = ? AND user_id = ? LIMIT 1",
            [$conversationId, $userId]
        ) !== null;
    }

    public function getMessages(int $conversationId, int $page = 1, int $limit = 50): array
    {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM messages WHERE conversation_id = ? ORDER BY created_at DESC LIMIT ?, ?";
        return $this->db->fetchAll($sql, [$conversationId, $offset, $limit]);
    }

    public function sendMessage(int $conversationId, int $senderId, string $content): int
    {
        $this->db->execute(
            "INSERT INTO messages (conversation_id, sender_id, content, created_at) VALUES (?, ?, ?, NOW())",
            [$conversationId, $senderId, $content]
        );
        $msgId = (int)$this->db->lastInsertId();
        $this->db->execute("UPDATE conversations SET updated_at = NOW() WHERE id = ?", [$conversationId]);
        $this->db->execute("UPDATE conversation_participants SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?", [$conversationId, $senderId]);
        return $msgId;
    }

    public function markRead(int $conversationId, int $userId): void
    {
        $this->db->execute(
            "UPDATE conversation_participants SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?",
            [$conversationId, $userId]
        );
    }

    public function getUnreadCount(int $userId): int
    {
        $sql = "SELECT COALESCE(SUM(
                    (SELECT COUNT(*) FROM messages WHERE conversation_id = cp.conversation_id AND created_at > COALESCE(cp.last_read_at, '1970-01-01'))
                ), 0) as cnt
                FROM conversation_participants cp WHERE cp.user_id = ?";
        $row = $this->db->fetch($sql, [$userId]);
        return (int)($row['cnt'] ?? 0);
    }
}
