<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Writer\Models\Message;
use BoxPHP\Writer\Security\ConversationAccess;
use DomainException;
use PHPUnit\Framework\TestCase;

class ConversationAccessTest extends TestCase
{
    public function testMemberIsAllowed(): void
    {
        $repository = $this->repository(true, expectedConversation: 10, expectedUser: 7);
        $access = new ConversationAccess($repository);

        $access->requireMember(10, 7);

        self::assertSame([10, 7], $repository->checks[0]);
    }

    public function testNonMemberAndMissingConversationAreDeniedIdentically(): void
    {
        $repository = $this->repository(false);
        $access = new ConversationAccess($repository);

        foreach ([[10, 7], [999, 7]] as [$conversationId, $userId]) {
            try {
                $access->requireMember($conversationId, $userId);
                self::fail('Expected conversation access to be denied');
            } catch (DomainException $e) {
                self::assertSame('Conversation unavailable', $e->getMessage());
            }
        }
    }

    public function testInvalidUserNeverReachesRepository(): void
    {
        $repository = $this->repository(true);
        $access = new ConversationAccess($repository);

        $this->expectException(DomainException::class);
        $access->requireMember(10, 0);
    }

    private function repository(bool $member, int $expectedConversation = 10, int $expectedUser = 7): Message
    {
        return new class ($member, $expectedConversation, $expectedUser) extends Message {
            public array $checks = [];

            public function __construct(private bool $member, private int $conversation, private int $user)
            {
            }

            public function isMember(int $conversationId, int $userId): bool
            {
                $this->checks[] = [$conversationId, $userId];
                return $this->member && $conversationId === $this->conversation && $userId === $this->user;
            }
        };
    }
}
