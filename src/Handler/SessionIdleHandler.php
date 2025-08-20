<?php
namespace App\Handler;

use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SessionIdleHandler
{
    protected $requestStack;
    protected $securityToken;
    protected $router;
    protected $maxIdleTime;

    public function __construct(
        RequestStack $requestStack,
        TokenStorageInterface $securityToken, 
        RouterInterface $router,
        $maxIdleTime = 0)
    {
        $this->requestStack = $requestStack;
        $this->securityToken = $securityToken;
        $this->router = $router;
        $this->maxIdleTime = $maxIdleTime;
    }

    public function onKernelRequest(RequestEvent $event)
    {
        $session = $this->requestStack->getSession();
        if (HttpKernelInterface::MAIN_REQUEST != $event->getRequestType()){
            return;
        }
        $route = $event->getRequest()->attributes->get('_route' );
        if ($this->maxIdleTime > 0 && !in_array($route, ['app_login'])) {
            $session->start();
            $lapse = time() - $session->getMetadataBag()->getLastUsed();
            if ($lapse > $this->maxIdleTime) {
                $this->securityToken->setToken(null);
                $minutes = gmdate("H:i:s", $lapse);
                $session->getFlashBag()->add('info', "Vous avez été déconnecté après ".$minutes." d'inactivité.");
                $event->setResponse(new RedirectResponse($this->router->generate('app_login')));
            }
        }
    }
}