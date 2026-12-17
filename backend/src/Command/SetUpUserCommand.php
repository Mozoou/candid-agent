<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('app:user:setup', "Crée l'unique utilisateur, ou remplace son e-mail et son mot de passe.")]
final readonly class SetUpUserCommand
{
    private const int PASSWORD_MIN_LENGTH = 12;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Adresse e-mail de connexion')] string $email): int
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([]) ?? new User($email);
        $user->setEmail($email);

        if (\count($violations = $this->validator->validate($user)) > 0) {
            $io->error((string) $violations->get(0)->getMessage());

            return Command::FAILURE;
        }

        // Asked interactively so that the password never ends up in the shell history.
        $password = $io->askHidden(\sprintf('Mot de passe (%d caractères minimum)', self::PASSWORD_MIN_LENGTH), static fn (?string $value): string => (string) $value);

        if (!\is_string($password) || mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $io->error(\sprintf('Le mot de passe doit contenir au moins %d caractères.', self::PASSWORD_MIN_LENGTH));

            return Command::FAILURE;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('Utilisateur %s enregistré.', $email));

        return Command::SUCCESS;
    }
}
