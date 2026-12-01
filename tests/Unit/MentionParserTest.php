<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Writer\Services\MentionParser;
use PHPUnit\Framework\TestCase;

class MentionParserTest extends TestCase
{
    public function testExtractsUniqueUsernamesInOrder(): void
    {
        $this->assertSame(
            ['alice', 'bob-smith'],
            MentionParser::extractUsernames('@alice and @bob-smith, again @alice')
        );
    }

    public function testIgnoresEmailsAndMentionsInsideWords(): void
    {
        $this->assertSame([], MentionParser::extractUsernames('mail user@example.com and user@alice'));
    }

    public function testExcludesAuthorAndCapsResults(): void
    {
        $content = '@author ' . implode(' ', array_map(
            static fn(int $index): string => '@user' . $index,
            range(1, 25)
        ));

        $result = MentionParser::extractUsernames($content, 'author');

        $this->assertCount(MentionParser::MAX_MENTIONS, $result);
        $this->assertNotContains('author', $result);
        $this->assertSame('user1', $result[0]);
    }
}
