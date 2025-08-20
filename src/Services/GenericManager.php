<?php

namespace App\Services;

use Monolog\Level;
use Monolog\Logger;
use App\Entity\User;
use App\Entity\Credit;
use App\Entity\Statut;
use ReflectionProperty;
use App\Types\TypeAction;
use App\Types\TypeStatut;
use App\Entity\Cotisation;
use App\Entity\Parametrage;
use App\Entity\Revenue;
use App\Types\TypeSQLOperators;
use App\Types\TypeGenericMessage;
use App\Services\PaginationManager;
use App\Entity\TableauAmortissement;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Handler\RotatingFileHandler;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class GenericManager {

    private $entityNamespace = "App\Entity\\";

    private const STATUT_ATTRIBUTE = 'statut';

    private const CREDIT_ENTITY = 'Credit';

    private const INITIER_PAR_ATTRIBUTE = 'initierPar';

    // private const PREFIX_SETTERS = 'set';

    // private const PREFIX_GETTERS = 'get';

    private $logger;

    public function __construct(
        private EntityManagerInterface $em,
        private RequestStack $requestStack,
        private AuthorizationCheckerInterface $authChecker,
        private Security $security,
        private Encryptor $encryptor,
        private TypeStatut $typeStatut
    )
    {
        // $this->em = $em;
        // $this->requestStack = $requestStack;
        // $this->authChecker = $authChecker;
        // $this->security = $security;
        $this->logger = new Logger('app_generic_logger');
        $this->logger->pushHandler(new RotatingFileHandler(dirname( __DIR__, 2).'/var/log/generic.log', 7, Level::Debug));
    }

    public function getParamValue($code){
        $param = $this->em->getRepository(Parametrage::class)->findOneBy(['code' => $code, 'actif' => true]);
        return $param != null ? $param->getValeur() : null;
    }

    public function getParam($code){
        $param = $this->em->getRepository(Parametrage::class)->findOneBy(['code' => $code, 'actif' => true]);
        return $param != null ? $param : null;
    }

    public function add($entity, $data, $files, $filesPath) : Array
    {
        try{
            $entityPath = $this->entityNamespace.$entity;
            $instance = new $entityPath();
            $properties = $this->entityPropertiesToArray($instance);
            foreach($data as $key => $value){
                if(in_array($key, $properties)){
                    $propertyType = new ReflectionProperty($instance, $key);
                    $propertyTypeName = $propertyType->getType()->getName();
                    if(str_contains($propertyTypeName, $this->entityNamespace)){
                        $value = $this->em->getRepository($propertyTypeName)->find($value);
                    }
                    $instance->$key = $value;
                }
            }
            // $arguments = $propertyType->getAttributes()[0]->getArguments();
            // if (array_key_exists('options', $arguments) && array_key_exists('comment', $arguments['options'])) {
            //     dd($arguments['options']['comment']);
            // }
            if(!empty($files)){
                foreach($files as $key => $file){
                    if($file != null){
                        $fileName = uniqid().'_.'.$file->guessExtension();
                        try { 
                            $file->move($filesPath, $fileName);
                            $instance->$key = $fileName;
                        } catch (FileException $ex) {
                            $this->logMessage($ex->getMessage());
                        }
                    }
                }
            }
            if(in_array(self::STATUT_ATTRIBUTE, $properties)){
                $key = self::STATUT_ATTRIBUTE;
                $instance->$key = $this->em->getRepository(Statut::class)->findOneByCode(TypeStatut::ATTENTE);
            }
            if(in_array(self::INITIER_PAR_ATTRIBUTE, $properties)){
                $key = self::INITIER_PAR_ATTRIBUTE;
                $instance->$key = $this->security->getUser();
            }
            //SPECIAL TREATMENT FOR CREDIT ENTITY
            if($entity == self::CREDIT_ENTITY){
                $reference = $this->em->getRepository(Credit::class)->generateReference();
                $instance->setReference($reference);
                $this->em->getRepository(TableauAmortissement::class)->create($instance, $this->em, TypeAction::CREATE);
            }
            //END SPECIAL TREATMENT FOR CREDIT ENTITY
            $this->em->persist($instance);
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::ADD_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::ADD_MESSAGE_FAILED
            ];
        }
    }

    public function update($entity, $id, $data, $files, $filesPath){
        try{
            $instance = $this->em->getRepository($this->entityNamespace.$entity)->find($this->encryptor->decrypt($id));
            $properties = $this->entityPropertiesToArray($instance);
            foreach($data as $key => $value){
                if(in_array($key, $properties)){
                    $propertyType = new ReflectionProperty($instance, $key);
                    $propertyTypeName = $propertyType->getType()->getName();
                    if(str_contains($propertyTypeName, $this->entityNamespace)){
                        $value = $this->em->getRepository($propertyTypeName)->find($value);
                    }
                    $instance->$key = $value;
                }
            }
            if(!empty($files)){
                foreach($files as $key => $file){
                    if($file != null){
                        $fileName = uniqid().'_.'.$file->guessExtension();
                        try { 
                            $file->move($filesPath, $fileName);
                            $instance->$key = $fileName;
                        } catch (FileException $ex) {
                            $this->logMessage($ex->getMessage());
                        }
                    }
                }
            }
            $instance->setUpdatedAt(new \DateTime());
            //SPECIAL TREATMENT FOR CREDIT ENTITY
            if($entity == self::CREDIT_ENTITY){
                $instance->setStatut($this->em->getRepository(Statut::class)->findOneByCode(TypeStatut::ATTENTE));
                $this->em->getRepository(TableauAmortissement::class)->create($instance, $this->em, TypeAction::UPDATE);
            }
            //END SPECIAL TREATMENT FOR CREDIT ENTITY
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::UPDATE_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::UPDATE_MESSAGE_FAILED
            ];
        }
    }

    public function delete($entity, $id){
        try{
            $obj = $this->em->getRepository($this->entityNamespace.$entity)->find($this->encryptor->decrypt($id));
            $this->em->remove($obj);
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::DELETE_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::DELETE_MESSAGE_FAILED
            ];
        }
    }

    public function enable($entity, $id){
        try{
            $obj = $this->em->getRepository($this->entityNamespace.$entity)->find($this->encryptor->decrypt($id));
            $obj->setActif(true);
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::ENABLE_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::ENABLE_MESSAGE_FAILED
            ];
        }
    }

    public function disable($entity, $id){
        try{
            $obj = $this->em->getRepository($this->entityNamespace.$entity)->find($this->encryptor->decrypt($id));
            $obj->setActif(false);
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::DISABLE_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::DISABLE_MESSAGE_FAILED
            ];
        }
    }

    public function statut($entity, $id, $statut){
        try{
            $obj = $this->em->getRepository($this->entityNamespace.$entity)->find($this->encryptor->decrypt($id));
            $statut = $this->em->getRepository(Statut::class)->findOneByCode($this->typeStatut->getConstantValue($statut));
            $obj->setStatut($statut);
            $this->em->flush();
            return [
                'status' => 'success',
                'message' => TypeGenericMessage::TRAITEMENT_MESSAGE_SUCCESS
            ];
        }catch(\Exception $ex){
            $this->logMessage($ex->getMessage());  
            return [
                'status' => 'error',
                'message' => TypeGenericMessage::TRAITEMENT_MESSAGE_FAILED
            ];
        }
    }

    public function findAll($entity, $ordersBy, $criteria = [])
    {
        $repo = $this->em->getRepository($entity);
        $qb = $repo->createQueryBuilder('obj');
        //to filter
        foreach ($criteria as $column => $c) {
            if ($c['operator'] == TypeSQLOperators::EQUAL) {
                $qb->andWhere('obj.' . $column . ' = ' . $c['value']);
            } elseif ($c['operator'] == TypeSQLOperators::LIKE) {
                $qb->andWhere('obj.' . $column . ' LIKE \'%' . $c['value'] . '%\'');
            }
        }
        //to order
        foreach($ordersBy as $column => $order){
            $qb->addOrderBy('obj.'.$column, $order);
        }
        return $qb->getQuery()->getResult();
    }

    public function findBy($entity, $criteria)
    {
        $repo = $this->em->getRepository($entity);
        $qb = $repo->createQueryBuilder('obj');
        foreach($criteria as $column => $c){
           
            if($c['operator'] == TypeSQLOperators::EQUAL){
                $qb->andWhere('obj.'.$column.' = '.$c['value']);
            }elseif($c['operator'] == TypeSQLOperators::LIKE){
                $qb->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
            }
        
        }
        return $qb->getQuery()->getResult();
    }


    public function list($entity, $criteria, $ordersBy, $currentPage, $itemsPerPage)
    {
        $resultTotal = null;
        $paginateQueryParams = $this->paginateQueryParams($currentPage, $itemsPerPage);
        $repo = $this->em->getRepository($entity);
        $qb = $repo->createQueryBuilder('obj');
        foreach($criteria as $column => $c){
            if($c['operator'] == TypeSQLOperators::EQUAL){
                $qb->andWhere('obj.'.$column.' = '.$c['value']);
            }elseif($c['operator'] == TypeSQLOperators::LIKE){
                $qb->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
            }elseif($c['operator'] == TypeSQLOperators::NULL){
                $qb->andWhere('obj.'.$column.' IS NULL');
            }
        }
        foreach($ordersBy as $column => $order){
            $qb->addOrderBy('obj.'.$column, $order);
        }
        if($currentPage != null){
            $qb->setFirstResult($paginateQueryParams['offset']);
            $qb->setMaxResults($paginateQueryParams['itemsPerPage']);
        }
        $result =  $qb->getQuery()->getResult();
        $paginator = new Paginator($result, false);
        $countAll = $repo->createQueryBuilder('obj')->select('count(obj.id)')->getQuery()->getSingleScalarResult();
        if(in_array($entity, [Cotisation::class, Revenue::class])){
            $qbTotal = $repo->createQueryBuilder('obj');
            $qbTotal->select("COALESCE(sum(obj.montant), 0) as totalAmount");
            foreach($criteria as $column => $c){
                if($c['operator'] == TypeSQLOperators::EQUAL){
                    $qbTotal->andWhere('obj.'.$column.' = '.$c['value']);
                }elseif($c['operator'] == TypeSQLOperators::LIKE){
                    $qbTotal->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
                }elseif($c['operator'] == TypeSQLOperators::NULL){
                    $qbTotal->andWhere('obj.'.$column.' IS NULL');
                }
            }
            $resultTotal = $qbTotal->getQuery()->getOneOrNullResult();
        }
        return [
            'totalItems' => (int)$countAll,
            'currentPage' => (int)$paginateQueryParams['page'],
            'itemsPerPage' => (int)$paginateQueryParams['itemsPerPage'],
            'items' => $paginator->getQuery(),
            'totalAmount' => $resultTotal != null && array_key_exists("totalAmount", $resultTotal) ? $resultTotal['totalAmount'] : null
        ];
    }

    public function search($entity, $criteria, $ordersBy, $currentPage, $itemsPerPage)
    {
        $resultTotal = null;
        $paginateQueryParams = $this->paginateQueryParams($currentPage, $itemsPerPage);
        $repo = $this->em->getRepository($entity);
        $qb = $repo->createQueryBuilder('obj');
        foreach($criteria as $column => $c){
            if($c['operator'] == TypeSQLOperators::EQUAL){
                $qb->andWhere('obj.'.$column.' = '.$c['value']);
            }elseif($c['operator'] == TypeSQLOperators::LIKE){
                $qb->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
            }elseif($c['operator'] == TypeSQLOperators::NULL){
                $qb->andWhere('obj.'.$column.' IS NULL');
            }
        }
        foreach($ordersBy as $column => $order){
            $qb->addOrderBy('obj.'.$column, $order);
        }
        if($currentPage != null){
            $qb->setFirstResult($paginateQueryParams['offset']);
            $qb->setMaxResults($paginateQueryParams['itemsPerPage']);
        }
        $result = $qb->getQuery()->getResult();
        $paginator = new Paginator($result, false);
        $qbCount = $repo->createQueryBuilder('obj');
        $qbCount->select('count(obj.id)');
        foreach($criteria as $column => $c){
            if($c['operator'] == TypeSQLOperators::EQUAL){
                $qbCount->andWhere('obj.'.$column.' = '.$c['value']);
            }elseif($c['operator'] == TypeSQLOperators::LIKE){
                $qbCount->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
            }elseif($c['operator'] == TypeSQLOperators::NULL){
                $qbCount->andWhere('obj.'.$column.' IS NULL');
            }elseif($c['operator'] == TypeSQLOperators::IN){
                $qbCount->andWhere('obj.'.$column.' IN ('.$c['value'].')');
            }
        }
        $countAll = $qbCount->getQuery()->getSingleScalarResult();
        if(in_array($entity, [Cotisation::class, Revenue::class])){
            $qbTotal = $repo->createQueryBuilder('obj');
            $qbTotal->select("COALESCE(sum(obj.montant), 0) as totalAmount");
            foreach($criteria as $column => $c){
                if($c['operator'] == TypeSQLOperators::EQUAL){
                    $qbTotal->andWhere('obj.'.$column.' = '.$c['value']);
                }elseif($c['operator'] == TypeSQLOperators::LIKE){
                    $qbTotal->andWhere('obj.'.$column.' LIKE \'%'.$c['value'].'%\'');
                }elseif($c['operator'] == TypeSQLOperators::NULL){
                    $qbTotal->andWhere('obj.'.$column.' IS NULL');
                }
            }
            $resultTotal = $qbTotal->getQuery()->getOneOrNullResult();
        }
        return [
            'totalItems' => (int)$countAll,
            'currentPage' => (int)$paginateQueryParams['page'],
            'itemsPerPage' => (int)$paginateQueryParams['itemsPerPage'],
            'items' => $paginator->getQuery(),
            'totalAmount' => $resultTotal != null && array_key_exists("totalAmount", $resultTotal) ? $resultTotal['totalAmount'] : null
        ];
    }

    public function entityPropertiesToArray($instance){
        $reflect = new \ReflectionClass($instance);
        $properties = $reflect->getProperties();
        return array_map(function($property){
            return $property instanceof \ReflectionProperty ? $property->getName() : null;
        }, $properties);
    }

    public function paginateQueryParams($req_page, $req_itemsPerPage)
    {
        $page = $req_page != null ? $req_page : 1; //to control no page sending by client
        $itemsPerPage = $req_itemsPerPage != null ? $req_itemsPerPage : PaginationManager::PAGINATION_ITEMS_PER_PAGE; //to control no itemsPerPage sending by client
        $offset = ($page - 1) * (int)$itemsPerPage;
        return [
            'page' => $page,
            'itemsPerPage' => $itemsPerPage,
            'offset' => (int)$offset
        ];
    }

    public function logMessage($message){
        $user = $this->security->getUser();
        $email = $user instanceof User ? $user->getEmail() : '';
        $log = '('.$email.') '.$message;
        $this->logger->error($log);
    }
}