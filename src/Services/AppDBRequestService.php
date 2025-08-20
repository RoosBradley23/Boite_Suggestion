<?php

namespace App\Services;

use Monolog\Level;
use Monolog\Logger;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Handler\RotatingFileHandler;


class AppDBRequestService {

    protected $em;

    protected $logger;

    public function __construct(
        EntityManagerInterface $em
    )
    {
        $this->em = $em;
        $this->logger = new Logger('app_generic_logger');
        $this->logger->pushHandler(new RotatingFileHandler(dirname( __DIR__, 2).'/var/log/db_request.log', 7, Level::Debug));
    }

    public function getDBConfiguration(){
        return $this->em->getConfiguration();
    }

    public function getDBConnection(){
        return $this->em->getConnection();
    }


    public function view_credits($membre_id){
        return $this->getDBConnection()->fetchAllAssociative("SELECT * FROM view_credits where id='".$membre_id."'");
    }

    public function view_operations_comptes($membre_id){
        return $this->getDBConnection()->fetchAllAssociative("SELECT * FROM view_operations_comptes where id='".$membre_id."'");
    }

    public function view_cotisations($membre_id){
        return $this->getDBConnection()->fetchAllAssociative("SELECT * FROM view_cotisations where id='".$membre_id."'");
    }


}