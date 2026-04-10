<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\CommentRating;
use App\Entity\Post;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testNewUser(): void
    {
        $user = new User();

        $this->assertNull($user->getId());
        $this->assertNull($user->getEmail());
        $this->assertEquals('', $user->getUsername());
        $this->assertContains('ROLE_USER', $user->getRoles());
        $this->assertInstanceOf(\DateTimeImmutable::class, $user->getCreatedAt());
    }

    public function testSettersAndGetters(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setUsername('testuser');
        $user->setPassword('hashed_password');
        $user->setRoles(['ROLE_ADMIN']);

        $this->assertEquals('test@example.com', $user->getEmail());
        $this->assertEquals('testuser', $user->getUsername());
        $this->assertEquals('hashed_password', $user->getPassword());
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_USER', $user->getRoles());
        $this->assertEquals('test@example.com', $user->getUserIdentifier());
    }

    public function testGetAverageRatingWithNoComments(): void
    {
        $user = new User();
        $this->assertEquals(0.0, $user->getAverageRating());
        $this->assertEquals(0, $user->getTotalRatingsReceived());
    }

    public function testEraseCredentials(): void
    {
        $user = new User();
        $user->eraseCredentials();
        $this->assertTrue(true); // just ensure it doesn't throw
    }

    public function testCollectionsInitialized(): void
    {
        $user = new User();
        $this->assertCount(0, $user->getPosts());
        $this->assertCount(0, $user->getComments());
        $this->assertCount(0, $user->getGivenRatings());
    }
}
