<?php

namespace App\Tests\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RatingControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testRateCommentRequiresLogin(): void
    {
        $author = $this->createUser('author@test.com', 'author', 'pass123');
        $post = $this->createPost($author, 'Post', 'Content that is long enough for the validator.');
        $comment = $this->createComment($author, $post, 'A comment');

        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 5]);
        $this->assertResponseRedirects();
    }

    public function testRateComment(): void
    {
        $author = $this->createUser('author2@test.com', 'author2', 'pass123');
        $rater = $this->createUser('rater@test.com', 'rater', 'pass123');
        $post = $this->createPost($author, 'Post', 'Content that is long enough for the validator.');
        $comment = $this->createComment($author, $post, 'A comment to rate');

        $this->client->loginUser($rater);
        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 4]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals(4.0, $response['average']);
        $this->assertEquals(1, $response['count']);
        $this->assertEquals(4, $response['userRating']);
    }

    public function testCannotRateOwnComment(): void
    {
        $author = $this->createUser('selfrate@test.com', 'selfrate', 'pass123');
        $post = $this->createPost($author, 'Post', 'Content that is long enough for the validator.');
        $comment = $this->createComment($author, $post, 'My own comment');

        $this->client->loginUser($author);
        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 5]);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testInvalidRatingValue(): void
    {
        $author = $this->createUser('author3@test.com', 'author3', 'pass123');
        $rater = $this->createUser('rater2@test.com', 'rater2', 'pass123');
        $post = $this->createPost($author, 'Post', 'Content that is long enough for the validator.');
        $comment = $this->createComment($author, $post, 'A comment');

        $this->client->loginUser($rater);
        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 6]);
        $this->assertResponseStatusCodeSame(400);
    }

    public function testUpdateExistingRating(): void
    {
        $author = $this->createUser('author4@test.com', 'author4', 'pass123');
        $rater = $this->createUser('rater3@test.com', 'rater3', 'pass123');
        $post = $this->createPost($author, 'Post', 'Content that is long enough for the validator.');
        $comment = $this->createComment($author, $post, 'A comment');

        $this->client->loginUser($rater);

        // First rating
        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 3]);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals(3.0, $response['average']);

        // Update rating
        $this->client->request('POST', '/comment/' . $comment->getId() . '/rate', ['value' => 5]);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals(5.0, $response['average']);
        $this->assertEquals(1, $response['count']); // Still 1 rating, just updated
    }

    private function createUser(string $email, string $username, string $password): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setUsername($username);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();
        return $user;
    }

    private function createPost(User $author, string $title, string $content): Post
    {
        $post = new Post();
        $post->setTitle($title);
        $post->setContent($content);
        $post->setAuthor($author);
        $this->em->persist($post);
        $this->em->flush();
        return $post;
    }

    private function createComment(User $author, Post $post, string $content): Comment
    {
        $comment = new Comment();
        $comment->setContent($content);
        $comment->setAuthor($author);
        $comment->setPost($post);
        $this->em->persist($comment);
        $this->em->flush();
        return $comment;
    }
}
