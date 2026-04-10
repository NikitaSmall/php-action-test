<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\CommentRating;
use App\Entity\Post;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class CommentTest extends TestCase
{
    public function testNewComment(): void
    {
        $comment = new Comment();

        $this->assertNull($comment->getId());
        $this->assertNull($comment->getContent());
        $this->assertNull($comment->getAuthor());
        $this->assertNull($comment->getPost());
        $this->assertInstanceOf(\DateTimeImmutable::class, $comment->getCreatedAt());
        $this->assertCount(0, $comment->getRatings());
    }

    public function testSettersAndGetters(): void
    {
        $comment = new Comment();
        $user = new User();
        $post = new Post();

        $comment->setContent('A test comment');
        $comment->setAuthor($user);
        $comment->setPost($post);

        $this->assertEquals('A test comment', $comment->getContent());
        $this->assertSame($user, $comment->getAuthor());
        $this->assertSame($post, $comment->getPost());
    }

    public function testGetAverageRatingWithNoRatings(): void
    {
        $comment = new Comment();
        $this->assertEquals(0.0, $comment->getAverageRating());
    }
}
