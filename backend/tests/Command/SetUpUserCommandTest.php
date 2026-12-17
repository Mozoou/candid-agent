<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SetUpUserCommandTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
    }

    public function testCreatesTheUserWithAHashedPassword(): void
    {
        self::assertSame(Command::SUCCESS, $this->runSetup('camille@example.test', 'correct-horse-battery')->getStatusCode());

        $users = $this->users();
        self::assertCount(1, $users);
        self::assertSame('camille@example.test', $users[0]->getUserIdentifier());
        self::assertNotSame('correct-horse-battery', $users[0]->getPassword());
        self::assertTrue($this->passwordIsValid($users[0], 'correct-horse-battery'));
    }

    public function testReplacesTheExistingUserInsteadOfAddingOne(): void
    {
        $this->runSetup('camille@example.test', 'correct-horse-battery');
        $this->runSetup('dominique@example.test', 'another-long-password');

        $users = $this->users();
        self::assertCount(1, $users);
        self::assertSame('dominique@example.test', $users[0]->getUserIdentifier());
        self::assertTrue($this->passwordIsValid($users[0], 'another-long-password'));
    }

    public function testRefusesInvalidInput(): void
    {
        self::assertSame(Command::FAILURE, $this->runSetup('not-an-email', 'correct-horse-battery')->getStatusCode());
        self::assertSame(Command::FAILURE, $this->runSetup('camille@example.test', 'short')->getStatusCode());
        self::assertCount(0, $this->users());
    }

    private function runSetup(string $email, string $password): CommandTester
    {
        self::assertNotNull(self::$kernel);
        $tester = new CommandTester((new Application(self::$kernel))->find('app:user:setup'));
        $tester->setInputs([$password]);
        $tester->execute(['email' => $email]);

        return $tester;
    }

    /** @return list<User> */
    private function users(): array
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(User::class)->findAll();
    }

    private function passwordIsValid(User $user, string $password): bool
    {
        return self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $password);
    }
}
