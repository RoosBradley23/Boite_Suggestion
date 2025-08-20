<?php

namespace App\Services;

use Monolog\Level;
use Monolog\Logger;
use App\Entity\User;
use App\Entity\Action;
use App\Traits\VoterTrait;
use App\Attributes\MethodDescription;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Handler\RotatingFileHandler;
use Doctrine\Common\Annotations\AnnotationReader;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AppActionRecorder {

    use VoterTrait;

    protected $em;

    protected $requestStack;

    protected $authChecker;

    protected $securityToken;

    protected $logger;

    public function __construct(
        EntityManagerInterface $em,
        RequestStack $requestStack,
        AuthorizationCheckerInterface $authChecker,
        TokenStorageInterface $securityToken
    )
    {
        $this->em = $em;
        $this->requestStack = $requestStack;
        $this->authChecker = $authChecker;
        $this->securityToken = $securityToken;
        $this->logger = new Logger('app_permissions_logger');
        $this->logger->pushHandler(new RotatingFileHandler(dirname( __DIR__, 2).'/var/log/permissions.log', 7, Level::Debug));
    }

    /**
    * Get current controller name
    */
    public function getControllerName($controller)
    {
        $pattern = "#Controller\\\([a-zA-Z]*)Controller#";
        $matches = array();
        preg_match($pattern, $controller, $matches);
        return $matches[1];
    }

    /**
    * Get current action name
    */
    public function getActionName($controller)
    {
        $pattern = "#::([a-zA-Z]*)#";
        $matches = array();
        preg_match($pattern, $controller, $matches);
        return $matches[1];
    }

    /**
     * To save new action to the database
     */
    public function recordAction(){
        $request = $this->requestStack->getCurrentRequest();
        $controller = $request->get('_controller');
        list($controllerObject, $controllerMethod) = explode('::', $controller);
        $reflectedMethod = new \ReflectionMethod($controllerObject, $controllerMethod);
        $action_annotations = $reflectedMethod->getAttributes(MethodDescription::class, \ReflectionAttribute::IS_INSTANCEOF)[0];
        $action_name = $this->getControllerName($controller).'::'.$this->getActionName($controller);
        $action_description = $action_annotations->getArguments()['description'];
        $search = $this->em->getRepository(Action::class)->findOneBy([
            "libelle" => $action_name
        ]);
        if($search == null){
            $action = new Action();
            $action->setLibelle($action_name);
            $action->setDescription($action_description);
            $this->em->persist($action);
            $this->em->flush();
        }
        if (!$this->authChecker->isGranted($action_name)) {
            if($this->securityToken->getToken() != null){
                $user = $this->securityToken->getToken()->getUser();
                $infos = $user instanceof User ? $user->getEmail() : '' .' ----------- ACTION : '.$action_name.' ----------- DESCRIPTION : '.$action_description;
                $this->logger->info($infos);
            }
            throw new AccessDeniedException();
        }
    }
}