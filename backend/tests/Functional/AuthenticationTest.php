<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AuthenticationTest extends WebTestCase
{
    private const string EMAIL = 'camille@example.test';
    private const string PASSWORD = 'correct-horse-battery';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient(server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::getContainer()->get('cache.rate_limiter')->clear();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();

        $user = new User(self::EMAIL);
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $entityManager->persist($user);
        $entityManager->flush();
    }

    public function testApiIsClosedToAnonymousVisitors(): void
    {
        foreach (['/api/me', '/api/docs'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseStatusCodeSame(401, $path);
        }
    }

    public function testLoginOpensASession(): void
    {
        $this->login(self::PASSWORD);
        self::assertResponseIsSuccessful();
        self::assertSame(['email' => self::EMAIL], $this->json());

        $this->client->request('GET', '/api/me');
        self::assertResponseIsSuccessful();
        self::assertSame(['email' => self::EMAIL], $this->json());
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->login('wrong-password');
        self::assertResponseStatusCodeSame(401);

        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testRepeatedFailuresAreThrottled(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->login('wrong-password');
        }

        $this->login(self::PASSWORD);
        self::assertResponseStatusCodeSame(401);
    }

    public function testLogoutClosesTheSession(): void
    {
        $this->login(self::PASSWORD);
        $this->client->request('POST', '/api/logout');
        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testLogoutRefusesGet(): void
    {
        $this->login(self::PASSWORD);
        $this->client->request('GET', '/api/logout');
        self::assertResponseStatusCodeSame(405);
    }

    public function testCrossOriginWriteIsRefused(): void
    {
        $this->login(self::PASSWORD);
        $this->client->request('POST', '/api/logout', server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/me');
        self::assertResponseIsSuccessful();
    }

    public function testLoginFromAnotherOriginIsRefused(): void
    {
        $this->client->setServerParameters(['HTTP_ORIGIN' => 'https://evil.example']);
        $this->login(self::PASSWORD);
        self::assertResponseStatusCodeSame(403);
    }

    public function testWriteWithoutOriginIsRefused(): void
    {
        $this->client->setServerParameters([]);
        $this->login(self::PASSWORD);
        self::assertResponseStatusCodeSame(403);
    }

    private function login(string $password): void
    {
        $this->client->jsonRequest('POST', '/api/login', ['email' => self::EMAIL, 'password' => $password]);
    }

    private function json(): mixed
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
