<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Models\Comment;
use BoxPHP\Writer\Tests\TestCase;

class CommentTest extends TestCase
{
    private Comment $commentModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->commentModel = new Comment(self::getConnection());
    }

    public function testCreateAndGetComments(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);

        $id1 = $this->commentModel->create([
            'post_id' => $post['id'],
            'user_id' => $user['id'],
            'content' => 'First comment!',
        ]);
        $this->assertGreaterThan(0, $id1);

        $id2 = $this->commentModel->create([
            'post_id' => $post['id'],
            'user_id' => $user['id'],
            'content' => 'Second comment!',
        ]);
        $this->assertGreaterThan(0, $id2);

        $comments = $this->commentModel->getByPostId($post['id']);
        $this->assertCount(2, $comments);
        $contents = array_column($comments, 'content');
        $this->assertContains('First comment!', $contents);
        $this->assertContains('Second comment!', $contents);
    }

    public function testDeleteComment(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);

        $id = $this->commentModel->create([
            'post_id' => $post['id'],
            'user_id' => $user['id'],
            'content' => 'Delete me',
        ]);

        $this->assertTrue($this->commentModel->deleteById($id, $user['id']));
        $comments = $this->commentModel->getByPostId($post['id']);
        $this->assertCount(0, $comments);
    }

    public function testDeleteNonOwnedComment(): void
    {
        $author = $this->createTestUser(['username' => 'author_' . uniqid()]);
        $commenter = $this->createTestUser(['username' => 'commenter_' . uniqid()]);
        $post = $this->createTestPost($author['id']);

        $id = $this->commentModel->create([
            'post_id' => $post['id'],
            'user_id' => $commenter['id'],
            'content' => 'My comment',
        ]);

        // Author cannot delete commenter's comment (by design - only comment owner)
        $this->assertFalse($this->commentModel->deleteById($id, $author['id']));
    }

    public function testPagination(): void
    {
        $user = $this->createTestUser();
        $post = $this->createTestPost($user['id']);

        for ($i = 1; $i <= 5; $i++) {
            $this->commentModel->create([
                'post_id' => $post['id'],
                'user_id' => $user['id'],
                'content' => "Comment {$i}",
            ]);
        }

        $page1 = $this->commentModel->getByPostId($post['id'], 1, 3);
        $this->assertCount(3, $page1);

        $page2 = $this->commentModel->getByPostId($post['id'], 2, 3);
        $this->assertCount(2, $page2);
    }
}
