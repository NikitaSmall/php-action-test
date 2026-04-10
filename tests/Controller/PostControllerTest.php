<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class PostControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Create fresh schema for each test
        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testHomepageShowsPosts(): void
    {
        $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Blog Posts');
    }

    public function testNewPostRequiresLogin(): void
    {
        $this->client->request('GET', '/post/new');
        $this->assertResponseRedirects('/login');
    }

    public function testCreatePost(): void
    {
        $user = $this->createUser('poster@test.com', 'poster', 'password123');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/post/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Publish')->form([
            'post[title]' => 'My Test Post',
            'post[content]' => 'This is the content of my test post with enough length.',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'My Test Post');
    }

    public function testShowPost(): void
    {
        $user = $this->createUser('viewer@test.com', 'viewer', 'password123');
        $post = $this->createPost($user, 'View This Post', 'Content that is long enough for the validator.');

        $this->client->request('GET', '/post/' . $post->getId());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'View This Post');
    }

    public function testEditPostOnlyByAuthor(): void
    {
        $author = $this->createUser('author@test.com', 'author', 'password123');
        $other = $this->createUser('other@test.com', 'other', 'password123');
        $post = $this->createPost($author, 'Author Post', 'Content that is long enough for the validator.');

        // Other user cannot edit
        $this->client->loginUser($other);
        $this->client->request('GET', '/post/' . $post->getId() . '/edit');
        $this->assertResponseStatusCodeSame(403);

        // Author can edit
        $this->client->loginUser($author);
        $crawler = $this->client->request('GET', '/post/' . $post->getId() . '/edit');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Update')->form([
            'post[title]' => 'Updated Title',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects();
    }

    public function testDeletePost(): void
    {
        $author = $this->createUser('deleter@test.com', 'deleter', 'password123');
        $post = $this->createPost($author, 'Delete Me', 'Content that is long enough for the validator.');
        $postId = $post->getId();

        $this->client->loginUser($author);

        // First visit the post page to start a session
        $crawler = $this->client->request('GET', '/post/' . $postId);

        // Submit the delete form from the page
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/');
    }

    public function testAddComment(): void
    {
        $author = $this->createUser('commenter@test.com', 'commenter', 'password123');
        $post = $this->createPost($author, 'Commentable Post', 'Content that is long enough for the validator.');

        $this->client->loginUser($author);
        $crawler = $this->client->request('GET', '/post/' . $post->getId());

        $form = $crawler->selectButton('Add Comment')->form([
            'comment[content]' => 'This is a test comment.',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects();

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.comment-body', 'This is a test comment.');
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

    private function createPost(User $author, string $title, string $content): \App\Entity\Post
    {
        $post = new \App\Entity\Post();
        $post->setTitle($title);
        $post->setContent($content);
        $post->setAuthor($author);

        $this->em->persist($post);
        $this->em->flush();

        return $post;
    }
}
