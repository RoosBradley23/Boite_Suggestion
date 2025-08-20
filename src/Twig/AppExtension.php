<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Doctrine\ORM\EntityManagerInterface;

class AppExtension extends AbstractExtension
{
    protected $em;

    public function __construct(
        EntityManagerInterface $em
    )
    {
        $this->em = $em;
    }

    public function getFilters()
    {
        return array(
            
        );
    }

    public function getFunctions()
    {
        return array(
            new \Twig\TwigFunction('isCaissier', array($this, 'isCaissier'))
        );
    }

    public function isCaissier($user)
    {
        $membre = $user->getMembre();
        if (is_null($membre)) {
            return false;
        } else {
            return empty($membre->getCaisses()) ? false : true;
        }
    }
}

