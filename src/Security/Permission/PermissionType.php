<?php

namespace App\Security\Permission;

use App\Services\AppActionRecorder;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PermissionType
{
    protected $urlGenerator;

    protected $router;

    protected $actionrecorder;

    public function __construct(
        UrlGeneratorInterface $urlGenerator,
        RouterInterface $router,
        AppActionRecorder $actionrecorder
    )
    {   
        $this->urlGenerator = $urlGenerator;
        $this->router = $router;
        $this->actionrecorder = $actionrecorder;
    }
    
    public function displayMenu($routes, $user)
    {
        /* grant all access to super admin */
        $grantAllAccessToUser = $user->grantAllAccessToUser();
        if ($grantAllAccessToUser) {
            return true;
        }
        /* end grant all access to super admin */
        //user direct permissions
        $userDirectPermissions = array_map(function($obj){
            if($obj->isActif() == true){
                return $obj->getAction()->getLibelle();
            }
        }, $user->getPermissions()->toArray());
        //user profil permissions
        $userProfilPermissions = array_map(function($obj){
            if($obj->isActif() == true){
                return $obj->getAction()->getLibelle();
            }
        }, $user->getProfil()->getPermissions()->toArray());
        //final permissions
        $userPermissions = array_merge($userDirectPermissions, $userProfilPermissions);
        if (is_array($routes)) {
            $permission = [];
            foreach($routes as $route){
                try{
                    $url = $this->urlGenerator->generate($route);
                }catch(\Exception $e){
                    $url = $this->urlGenerator->generate($route, ["id" => 1]);
                }
                $routeInfos = $this->router->match($url);
                $controller = $routeInfos['_controller'];
                $permission[] = $this->actionrecorder->getControllerName($controller).'::'.$this->actionrecorder->getActionName($controller);
            }
            $commonValues = array_intersect($permission, $userPermissions);
            if (!empty($commonValues)) {
                return true;
            }
        } else {
            try{
                $url = $this->urlGenerator->generate($routes);
            }catch(\Exception $e){
                $url = $this->urlGenerator->generate($routes, ["id" => 1]);
            }
            $routeInfos = $this->router->match($url);
            $controller = $routeInfos['_controller'];
            $permission = $this->actionrecorder->getControllerName($controller).'::'.$this->actionrecorder->getActionName($controller);
            if (in_array($permission, $userPermissions)) {
                return true;
            }
        }
        return false;
    }
}