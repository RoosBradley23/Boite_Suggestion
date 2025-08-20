<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\Token;
use App\Services\AppSendMessage;
use Twig\Environment;
use App\Traits\UserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AdminTwoFactorForm implements TwoFactorFormRendererInterface
{
    use UserTrait;

    /**
     * @var Environment
     */
    private $twigEnvironment;

    private $securityToken;

    private $em;

    public function __construct(
        Environment $twigRenderer,
        TokenStorageInterface $securityToken,
        EntityManagerInterface $em
    )
    {
        $this->twigEnvironment = $twigRenderer;
        $this->securityToken = $securityToken;
        $this->em = $em;
    }

    function generateNumericOTP($n) {
        // Take a generator string which consist of
        // all numeric digits
        $generator = "1357902468";
        // Iterate for n-times and pick a single character
        // from generator and append it to $result
          
        // Login for generating a random character from generator
        //     ---generate a random number
        //     ---take modulus of same with length of generator (say i)
        //     ---append the character at place (i) from generator to result
        $result = "";
        for ($i = 1; $i <= $n; $i++) {
            $result .= substr($generator, (rand()%(strlen($generator))), 1);
        }
        // Return result
        return $result;
    }

    public function renderForm(Request $request, array $templateVars): Response
    {
        $user = null;
        if($this->securityToken->getToken() != null){
            $user = $this->securityToken->getToken()->getUser();
            $code = $this->generateNumericOTP(6);
            $validity = $this->reelTimeZoneObject()->modify("+1 hour");//date("Y-m-d H:i:s", strtotime("+1 hour"));
            $verifyToken = $this->em->getRepository(Token::class)->findOneBy([
                "code" => $code,
                "user" => $user
            ]);
            //dd($user);
            if($verifyToken == null && $user instanceof User){
                // $token = new Token();
                // $token
                // ->setCode($code)
                // ->setValidity($validity)
                // ->setUser($user);
                // $this->em->persist($token);
                // $user->setCode2FA($code);
                // $this->em->flush();
                // $this->appSendMessage->sendUnique($code, $user->getTel1());
                $content = $this->twigEnvironment->render('security/two-factor-auth.html.twig');
                $response = new Response();
                $response->setContent($content);
                return $response;
            }
        }
    }
}