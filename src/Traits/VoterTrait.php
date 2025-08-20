<?php

namespace App\Traits;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;

trait VoterTrait
{
  public function havePermissions($permission, $user)
  {
    /* grant all access to super admin */
    $grantAllAccessToUser = $user->grantAllAccessToUser();
    if ($grantAllAccessToUser) {
      return true;
    }
    /* end grant all access to super admin */
    // $userPermissions = array_map(function ($obj) {
    //   if($obj->isActif() == true){
    //     return $obj->getAction()->getNom();
    //   }
    // }, $user->getPermissions()->toArray());
    //user direct permissions
    $userDirectPermissions = array_map(function ($obj) {
      if ($obj->isActif() == true) {
        return $obj->getAction()->getLibelle();
      }
    }, $user->getPermissions()->toArray());
    //user profil permissions
    $userProfilPermissions = array_map(function ($obj) {
      if ($obj->isActif() == true) {
        return $obj->getAction()->getLibelle();
      }
    }, $user->getProfil()->getPermissions()->toArray());
    //final permissions
    $userPermissions = array_merge($userDirectPermissions, $userProfilPermissions);
    if (is_array($permission)) {
      $commonValues = array_intersect($permission, $userPermissions);
      if (!empty($commonValues)) {
        return true;
      }
    } else {
      if (in_array($permission, $userPermissions)) {
        return true;
      }
    }
    return false;
  }

  public function callVotersForSingleAction($attribute, $subject = null)
  {
    return $this->denyAccessUnlessGranted($attribute, $subject);
  }

  public function callVotersForMultipleActions($attributes, $subject = null)
  {
    if (!$this->isGranted($attributes, $subject)) {
      throw new AccessDeniedException();
    }
  }
}
