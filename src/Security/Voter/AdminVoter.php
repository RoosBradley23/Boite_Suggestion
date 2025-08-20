<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Traits\VoterTrait;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class AdminVoter extends Voter
{
    use VoterTrait;

    public const APP_RESSOURCES = [
        
    ];

    protected function supports(string $attribute, $subject): bool
    {
        //return in_array($subject, self::APP_RESSOURCES);
        return true;
    }

    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        // if the user is anonymous, do not grant access
        if (!$user instanceof User) {
            return false;
        }
        // ... (check conditions and return true to grant permission) ...
        return $this->havePermissions($attribute, $user);
    }
}
