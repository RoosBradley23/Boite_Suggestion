<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CredentialsInterface;

class CustomPasswordBadge implements CredentialsInterface
{
    private $passwordHasher;

    private $plaintextPassword;

    private $email;

    private $em;

    public function __construct(
        UserPasswordHasherInterface $passwordHasher,
        String $plaintextPassword,
        String $email,
        EntityManagerInterface $em
    )
    {
        $this->passwordHasher = $passwordHasher;
        $this->plaintextPassword = $plaintextPassword;
        $this->email = $email;
        $this->em = $em;
    }

    public function isResolved(): bool
    {
        $resolved = false;
        $user = null;
        $repo = $this->em->getRepository(User::class);
        if($repo instanceof UserRepository){
            $user = $repo->loadUserByIdentifier($this->email);
        }
        if ($user instanceof User && $this->passwordHasher->isPasswordValid($user, $this->plaintextPassword)) {
            $resolved = true;
        }
        return $resolved;
    }
}