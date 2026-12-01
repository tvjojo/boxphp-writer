<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Security\Gate;
use PHPUnit\Framework\TestCase;

class WriterGateTest extends TestCase
{
    public function testDefinedAbilityAllowsOwner(): void
    {
        $gate = new Gate();
        $gate->define('post.delete', static fn(int $actorId, array $post): bool => $actorId === (int)$post['user_id']);

        $this->assertTrue($gate->allows(7, 'post.delete', [['user_id' => 7]]));
        $this->assertFalse($gate->allows(8, 'post.delete', [['user_id' => 7]]));
    }

    public function testUndefinedAbilityFailsClosed(): void
    {
        $gate = new Gate();

        $this->assertFalse($gate->allows(7, 'post.delete', [['user_id' => 7]]));
        $this->expectException(\RuntimeException::class);
        $gate->authorize(7, 'post.delete', [['user_id' => 7]]);
    }
}
