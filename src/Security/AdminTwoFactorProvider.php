<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\Token;
use App\Traits\UserTrait;
use App\Security\AdminTwoFactorForm;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorProviderInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;

class AdminTwoFactorProvider implements TwoFactorProviderInterface
{

    use UserTrait;

    private $requestStack;

    private $adminTwoFactorForm;

    private $em;

    public function __construct(
        AdminTwoFactorForm $adminTwoFactorForm,
        RequestStack $requestStack,
        EntityManagerInterface $em
    )
    {
        $this->adminTwoFactorForm = $adminTwoFactorForm;
        $this->requestStack = $requestStack;
        $this->em = $em;
    }

    /**
     * The method is called after successful login.
     * The method has to decide if the user should be asked for two-factor authentication from that provider. 
     * In that case return true, otherwise false
     */
    public function beginAuthentication(AuthenticationContextInterface $context): bool
    {
        return true;
    }
    
    /**
     * This method is where you should to the preparation work for your two-factor provider.
     * E.g. the otp authenticator is generating a code and sending it to the user.
     */
    public function prepareAuthentication($user): void
    {
        //the api set the otp on the user first login point
        //so it's not necessary here to request otp sending
    }

    /**
     * This method is responsible for validating the authentication code entered by the user.
     * Return true if the code was correct or false when it was wrong.
     */
    public function validateAuthenticationCode($user, string $authenticationCode): bool
    {
        $request = $this->requestStack->getCurrentRequest();
        $code2FA = $user->getCode2FA();
        $codeTwoFactor = $request->get('codeTwoFactor');
        if ($code2FA != $codeTwoFactor) {
            return false;
        } else {
            $verifyToken = $this->em->getRepository(Token::class)->findOneBy([
                "code" => $code2FA,
                "user" => $user
            ]);
            $validity = $verifyToken->getValidity();
            $newValidity = $this->reelTimeZoneConverter($validity->format('Y-m-d H:i:s'),);
            if ($this->reelTimeZoneObject() >= $newValidity) {
                return false;
            }
        }
        return true;
    }

    /**
     * This method has to provide a service for rendering the authentication form.
     */
    public function getFormRenderer(): TwoFactorFormRendererInterface
    {
        return $this->adminTwoFactorForm;
    }
}