<?php

namespace App\Security;

use App\Traits\UserTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

class AppAccessDeniedHandler implements AccessDeniedHandlerInterface
{
    use UserTrait;

    private $urlGenerator;

    private $router;

    //private $flashBag;

    public function __construct(
        UrlGeneratorInterface $urlGenerator,
        RouterInterface $router
        //FlashBagInterface $flashBag
    )
    {   
        $this->urlGenerator = $urlGenerator;
        $this->router = $router;
        //$this->flashBag = $flashBag;
    }

    public function handle(Request $request, AccessDeniedException $accessDeniedException): ?RedirectResponse
    {
        //$this->flashBag->add('errorNotification', "Vous n'avez pas les permissions requises pour effectuer cette action.");
        return new RedirectResponse($this->urlGenerator->generate('dashboard'));
    }
}