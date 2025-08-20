<?php

namespace App\Traits;

use Symfony\Component\HttpFoundation\Response;

trait AppTrait
{
  public function isCaissier($user)
  {
    $membre = $user->getMembre();
    if (is_null($membre)) {
      return false;
    } else {
      return empty($membre->getCaisses()) ? false : true;
    }
  }

  public function changeDateFormat($var)
  {
    $date = str_replace('/', '-', $var);
    return date('Y-m-d', strtotime($date));
  }

  public function getDatesFromPeriode($periode)
  {
    $date1 = substr($periode, 0, 10);
    $date2 = substr($periode, 13, 10);
    return [$date1, $date2];
  }

  public function createDirectoryIfNotExists($directory)
  {
    if (!is_dir($directory)) {
      if (false === @mkdir($directory, 0777, true) && !is_dir($directory)) {
        $this->addFlash('errorNotification', "Impossible de créer le dossier.");
        return false;
      }
    }
    return true;
  }

  public function createDateFromString($string)
  {
    return \DateTime::createFromFormat("d/m/Y", $string);
  }

  public function checkFormToken($token)
  {
    if (!$this->isCsrfTokenValid('formToken', $token)) {
      return new Response(
        'Operation not allowed',
        Response::HTTP_BAD_REQUEST,
        ['content-type' => 'text/plain']
      );
    }
  }

  public function getAllMonthsInPeriode($start, $end)
  {
    $interval = \DateInterval::createFromDateString('1 month');
    $period   = new \DatePeriod($start, $interval, $end);
    return $period;
  }

  public function createCurrentDateObject(){
    return \DateTime::createFromFormat("d/m/Y", date("d/m/Y"), new \DateTimeZone("Africa/Lome"));
  }
}
