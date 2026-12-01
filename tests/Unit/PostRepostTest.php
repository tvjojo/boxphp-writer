<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Database\PdoConnection;
use BoxPHP\Writer\Models\Post;
use PHPUnit\Framework\TestCase;

class PostRepostTest extends TestCase
{
    public function testDuplicateShareRollsBackWithoutCreatingPost(): void
    {
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('rollBack');
        $pdo->expects($this->never())->method('commit');

        $model = $this->createPostModel($pdo);
        $model->expects($this->once())->method('share')->with(10, 20)->willReturn(false);
        $model->expects($this->never())->method('create');

        $this->assertNull($model->repost(10, 20, '转发内容'));
    }

    public function testSuccessfulRepostCreatesSharedPostAndCommits(): void
    {
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('commit');
        $pdo->expects($this->never())->method('rollBack');

        $model = $this->createPostModel($pdo);
        $model->expects($this->once())->method('share')->with(10, 20)->willReturn(true);
        $model->expects($this->once())->method('create')->with([
            'user_id' => 20,
            'content' => '转发内容',
            'type' => 'text',
            'shared_post_id' => 10,
        ])->willReturn(30);

        $this->assertSame(30, $model->repost(10, 20, '转发内容'));
    }

    public function testCreateExceptionRollsBackAndIsRethrown(): void
    {
        $exception = new \RuntimeException('create failed');
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('inTransaction')->willReturn(true);
        $pdo->expects($this->once())->method('rollBack');
        $pdo->expects($this->never())->method('commit');

        $model = $this->createPostModel($pdo);
        $model->expects($this->once())->method('share')->willReturn(true);
        $model->expects($this->once())->method('create')->willThrowException($exception);

        $this->expectExceptionObject($exception);
        $model->repost(10, 20, '转发内容');
    }

    private function createPostModel(\PDO $pdo): Post
    {
        $db = $this->createMock(PdoConnection::class);
        $db->expects($this->once())->method('getPdo')->willReturn($pdo);
        return $this->getMockBuilder(Post::class)
            ->setConstructorArgs([$db])
            ->onlyMethods(['share', 'create'])
            ->getMock();
    }
}
