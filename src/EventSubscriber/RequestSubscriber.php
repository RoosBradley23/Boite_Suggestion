<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Types\TypeGenericMessage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RequestSubscriber implements EventSubscriberInterface
{
    private $securityToken;

    private $urlgenerator;
    
    public function __construct(
        TokenStorageInterface $securityToken,
        UrlGeneratorInterface $urlgenerator
    )
    {
        $this->securityToken = $securityToken;
        $this->urlgenerator = $urlgenerator;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            // don't do anything if it's not the main request
            return;
        }
        $route = $event->getRequest()->attributes->get('_route');
        if($this->securityToken->getToken() != null){
            $user = $this->securityToken->getToken()->getUser();
            if($user instanceof User){
                if($user->isDefaultPasswordUsed() == false && !in_array($route, ["app_user_update_password_form", "app_user_update_password"])){
                    $event->getRequest()->getSession()->getFlashBag()->add('info', TypeGenericMessage::UPDATE_PWD_FORCED_MESSAGE);
                    $event->setResponse(new RedirectResponse($this->urlgenerator->generate('app_user_update_password_form')));
                    $event->stopPropagation();
                }
            }
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onKernelRequest',
        ];
    }
}
