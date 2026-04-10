<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityControllerTest extends WebTestCase
{
    private \Symfony\Bundle\FrameworkBundle\KernelBrowser $client;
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

    public function testLoginPage(): void
    {
        $this->client->request('GET', '/login');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Login');
    }

    public function testRegisterPage(): void
    {
        $this->client->request('GET', '/register');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Register');
    }

    public function testSuccessfulRegistration(): void
    {
        $crawler = $this->client->request('GET', '/register');

        $form = $crawler->selectButton('Create Account')->form([
            'registration_form[username]' => 'newuser',
            'registration_form[email]' => 'newuser@test.com',
            'registration_form[plainPassword][first]' => 'password123',
            'registration_form[plainPassword][second]' => 'password123',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/login');

        // Verify user was created
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'newuser@test.com']);
        $this->assertNotNull($user);
        $this->assertEquals('newuser', $user->getUsername());
    }

    public function testLoginRedirectsAuthenticatedUser(): void
    {
        $user = $this->createUser('loggedin@test.com', 'loggedin', 'password123');
        $this->client->loginUser($user);

        $this->client->request('GET', '/login');
        $this->assertResponseRedirects('/');
    }

    public function testRegisterRedirectsAuthenticatedUser(): void
    {
        $user = $this->createUser('loggedin2@test.com', 'loggedin2', 'password123');
        $this->client->loginUser($user);

        $this->client->request('GET', '/register');
        $this->assertResponseRedirects('/');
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
}
