<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class PostTest extends TestCase
{
    public function testNewPost(): void
    {
        $post = new Post();

        $this->assertNull($post->getId());
        $this->assertNull($post->getTitle());
        $this->assertNull($post->getContent());
        $this->assertNull($post->getAuthor());
        $this->assertNull($post->getUpdatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $post->getCreatedAt());
        $this->assertCount(0, $post->getComments());
    }

    public function testSettersAndGetters(): void
    {
        $post = new Post();
        $user = new User();
        $user->setUsername('author');

        $post->setTitle('Test Title');
        $post->setContent('This is test content for the post.');
        $post->setAuthor($user);

        $this->assertEquals('Test Title', $post->getTitle());
        $this->assertEquals('This is test content for the post.', $post->getContent());
        $this->assertSame($user, $post->getAuthor());
    }

    public function testUpdatedAt(): void
    {
        $post = new Post();
        $this->assertNull($post->getUpdatedAt());

        $now = new \DateTimeImmutable();
        $post->setUpdatedAt($now);
        $this->assertSame($now, $post->getUpdatedAt());
    }

    public function testAddComment(): void
    {
        $post = new Post();
        $comment = new Comment();

        $post->addComment($comment);
        $this->assertCount(1, $post->getComments());
        $this->assertSame($post, $comment->getPost());

        // Adding same comment again should not duplicate
        $post->addComment($comment);
        $this->assertCount(1, $post->getComments());
    }
}
