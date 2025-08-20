<?php

namespace App\Traits;

trait UserTrait
{

  public function returnCalendar()
  {
    setlocale(LC_TIME, 'fr_FR');
    return utf8_encode(strftime('%A, %d %B %Y'));
  }

  /* Récupérer la route précédente */
  public function getRefererParams($request)
  {
    $referer = $request->headers->get('referer');
    $baseUrl = $request->getBaseUrl();
    $lastPath = substr($referer, strpos($referer, $baseUrl) + strlen($baseUrl));
    return $this->get('router')->getMatcher()->match($lastPath);
  }

  public function newDateForPasswordExpiration()
  {
    return new \DateTime(date('Y-m-d', strtotime("+3 months", strtotime(date('Y-m-d')))));
  }

  public function reelTimeZone()
  {
    $dt = new \DateTime('now', new \DateTimezone('Africa/Lome'));
    return $dt->format('H:i:s');
  }

  public function reelTimeZoneObject()
  {
    $dt = new \DateTime('now', new \DateTimezone('Africa/Lome'));
    return $dt;
  }

  public function reelTimeZoneConverter($time)
  {
    $dt = new \DateTime($time, new \DateTimezone('Africa/Lome'));
    return $dt;
  }
  
  public function convertDureeConnexionToString(\DateTime $debut, \DateTime $fin)
  {
    $laDuree = $fin->diff($debut);
    return $laDuree->format('%h heures %i minutes %s secondes');
  }

}
