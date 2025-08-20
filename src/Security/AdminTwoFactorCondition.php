<?php

namespace App\Security;

use App\Entity\User;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Condition\TwoFactorConditionInterface;

class AdminTwoFactorCondition implements TwoFactorConditionInterface
{

  /**
   * Check if two-factor authentication should be performed for the user under current conditions.
   */
  public function shouldPerformTwoFactorAuthentication(AuthenticationContextInterface $context): bool
  {
    $user = $context->getToken()->getUser();
    if ($user && $user instanceof User && $user->isHasTwoFactorAuth() == true) {
      return true;
    }
    return false;
  }
}
