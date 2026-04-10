<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\CommentRating;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class CommentRatingTest extends TestCase
{
    public function testNewCommentRating(): void
    {
        $rating = new CommentRating();

        $this->assertNull($rating->getId());
        $this->assertNull($rating->getValue());
        $this->assertNull($rating->getRater());
        $this->assertNull($rating->getComment());
        $this->assertInstanceOf(\DateTimeImmutable::class, $rating->getCreatedAt());
    }

    public function testSettersAndGetters(): void
    {
        $rating = new CommentRating();
        $user = new User();
        $comment = new Comment();

        $rating->setValue(4);
        $rating->setRater($user);
        $rating->setComment($comment);

        $this->assertEquals(4, $rating->getValue());
        $this->assertSame($user, $rating->getRater());
        $this->assertSame($comment, $rating->getComment());
    }
}
