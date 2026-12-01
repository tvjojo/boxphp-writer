<?php

namespace BoxPHP\Writer\Security;

use BoxPHP\Writer\Models\Message;
use DomainException;

/**
 * 会话授权边界：读取、已读回写和发送之前必须验证成员身份。
 */
final class ConversationAccess
{
    public function __construct(private Message $messages)
    {
    }

    public function requireMember(int $conversationId, int $userId): void
    {
        if ($userId <= 0 || !$this->messages->isMember($conversationId, $userId)) {
            // 不存在与非成员使用同一异常，避免泄露会话存在性。
            throw new DomainException('Conversation unavailable');
        }
    }
}
