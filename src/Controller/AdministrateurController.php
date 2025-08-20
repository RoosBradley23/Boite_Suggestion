<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Profil;
use App\Traits\AppTrait;
use App\Traits\UserTrait;
use Psr\Log\LoggerInterface;
use App\Entity\Administrateur;
use App\Types\TypeSQLOperators;
use App\Services\GenericManager;
use App\Types\TypeGenericMessage;
use App\Services\AppActionRecorder;
use App\Services\PaginationManager;
use App\Attributes\MethodDescription;
use App\Services\AppPasswordGenerator;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\AdministrateurRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdministrateurController extends AbstractController
{
    use AppTrait, UserTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private PaginationManager $paginationManager,
        private AppActionRecorder $actionrecorder,
        private GenericManager $genericManager
    )
    {

    }

    public function getEntityRepository(){
        $repo = $this->em->getRepository(Administrateur::class);
        if($repo instanceof AdministrateurRepository){
            return $repo;
        }
    }

    #[Route('/administrateur', name: 'administrateur_index')]
    #[MethodDescription(name: '', description: 'LISTE DES ADMINISTRATEURS')]
    public function index(Request $request): Response
    {
        $this->actionrecorder->recordAction();
        $criteria = [];
        $search = "no";
        if($request->isMethod('POST')){
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->request->get('page'));
            $data = $this->genericManager->search(Administrateur::class, $criteria, ['nom' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
            $search = "yes";
        }else{
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->query->get('page'));
            $data = $this->genericManager->list(Administrateur::class, $criteria, ['nom' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
        }
        $paginateData = $this->paginationManager->paginateData($data, $currentPage);
        $profils = $this->genericManager->findAll(Profil::class, ['libelle' => 'ASC'], ['actif' => ['operator' => TypeSQLOperators::EQUAL,'value' => true]]);
        return $this->render('administrateur/index.html.twig', [
            'controller_name' => 'AdministrateurController',
            'data' => $paginateData['items'],
            'pagination' => $paginateData['pagination'],
            'search' => $search,
            'profils' => $profils,
            'entity' => 'Administrateur',
            'menuParent' => 'Administrateur',
            'mainPageTitle' => 'Administrateur',
            'mainPageSubtitle' => 'Administrateur'
        ]);
    }

    #[Route('/administrateur/add', name: 'administrateur_add')]
    #[MethodDescription(name: '', description: 'AJOUTER UN ADMINISTRATEUR')]
    public function add(Request $request, LoggerInterface $logger, UserPasswordHasherInterface $passwordHasher, AppPasswordGenerator $pwdGenerator): Response
    {
        $this->actionrecorder->recordAction();
        try{
            $profil = $this->em->getRepository(Profil::class)->find($request->request->get('profil'));
            $instance = new Administrateur();
            $instance->setNom($request->request->get('nom'));
            $instance->setTelephone($request->request->get('telephone'));
            $user = new User();
            $plaintextPassword = $pwdGenerator->generate();
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $plaintextPassword
            );
            $user->setProfil($profil);
            $user->setEmail($request->request->get('email'));
            $user->setUsername($request->request->get('username'));
            $user->setPassword($hashedPassword);
            $user->setAdministrateur($instance);
            $this->em->persist($instance);
            $this->em->persist($user);
            $this->em->flush(); 
            $this->addFlash('success', TypeGenericMessage::ADD_MESSAGE_SUCCESS);
            $this->addFlash('info', 'MOT DE PASSE PAR DEFAUT : '.$plaintextPassword);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());  
            $this->addFlash('error', TypeGenericMessage::ADD_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

    #[Route('/administrateur/update/{id}', name: 'administrateur_update')]
    #[MethodDescription(name: '', description: 'MODIFIER UN ADMINISTRATEUR')]
    public function update(
        Request $request, 
        LoggerInterface $logger,
        Encryptor $encryptor,
        $id): Response
    {
        $this->actionrecorder->recordAction();
        try{
            $profil = $this->em->getRepository(Profil::class)->find($request->request->get('profil'));
            $instance = $this->em->getRepository(Administrateur::class)->find($encryptor->decrypt($id));
            $instance->setNom($request->request->get('nom'));
            $instance->setTelephone($request->request->get('telephone'));
            $user = $instance->getUser();
            $user->setProfil($profil);
            $user->setEmail($request->request->get('email'));
            $user->setUsername($request->request->get('username'));
            $this->em->flush(); 
            $this->addFlash('success', TypeGenericMessage::UPDATE_MESSAGE_SUCCESS);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());  
            $this->addFlash('error', TypeGenericMessage::UPDATE_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

    #[Route('/administrateur/delete/{id}', name: 'administrateur_delete')]
    #[MethodDescription(name: '', description: 'SUPPRIMER UN ADMINISTRATEUR')]
    public function delete($id, Encryptor $encryptor, LoggerInterface $logger){
        $this->actionrecorder->recordAction();
        try{
            $obj = $this->em->getRepository(Administrateur::class)->find($encryptor->decrypt($id));
            $this->em->remove($obj);
            $this->em->flush();
            $this->addFlash('success', TypeGenericMessage::DELETE_MESSAGE_SUCCESS);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());
            $this->addFlash('error', TypeGenericMessage::DELETE_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

    #[Route('/administrateur/enable/{id}', name: 'administrateur_enable')]
    #[MethodDescription(name: '', description: "ACTIVER LE COMPTE D'UN ADMINISTRATEUR")]
    public function enable($id, Encryptor $encryptor, LoggerInterface $logger){
        $this->actionrecorder->recordAction();
        try{
            $obj = $this->em->getRepository(Administrateur::class)->find($encryptor->decrypt($id));
            $user = $obj->getUser();
            $obj->setActif(true);
            $obj->setDateDesactivation(NULL);
            $user->setEnabled(true);
            $user->setActif(true);
            $user->setCredentialsExpireAt($this->newDateForPasswordExpiration());
            $this->em->flush();
            $this->addFlash('success', TypeGenericMessage::ENABLE_MESSAGE_SUCCESS);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());
            $this->addFlash('error', TypeGenericMessage::ENABLE_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

    #[Route('/administrateur/disable/{id}', name: 'administrateur_disable')]
    #[MethodDescription(name: '', description: "DESACTIVER LE COMPTE D'UN ADMINISTRATEUR")]
    public function disable($id, Encryptor $encryptor, LoggerInterface $logger, Request $request){
        $this->actionrecorder->recordAction();
        try{
            $obj = $this->em->getRepository(Administrateur::class)->find($encryptor->decrypt($id));
            $user = $obj->getUser();
            $obj->setActif(false);
            $obj->setDateDesactivation($this->createDateFromString($request->request->get('dateDesactivation')));
            $user->setEnabled(false);
            $user->setActif(false);
            $this->em->flush();
            $this->addFlash('success', TypeGenericMessage::DISABLE_MESSAGE_SUCCESS);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());
            $this->addFlash('error', TypeGenericMessage::DISABLE_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

    #[Route('/administrateur/reset/{id}', name: 'administrateur_reset')]
    #[MethodDescription(name: '', description: "REINITIALISER LE MOT DE PASSE D'UN ADMINISTRATEUR")]
    public function reset(
        LoggerInterface $logger,
        Encryptor $encryptor,
        UserPasswordHasherInterface $passwordHasher, 
        AppPasswordGenerator $pwdGenerator,
        $id): Response
    {
        $this->actionrecorder->recordAction();
        try{
            $instance = $this->em->getRepository(Administrateur::class)->find($encryptor->decrypt($id));
            $user = $instance->getUser();
            $plaintextPassword = $pwdGenerator->generate();
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $plaintextPassword
            );
            $user->setCredentialsExpireAt($this->newDateForPasswordExpiration());
            $user->setPassword($hashedPassword);
            $this->em->flush(); 
            $this->addFlash('success', TypeGenericMessage::RESET_MESSAGE_SUCCESS);
            $this->addFlash('info', 'NOUVEAU MOT DE PASSE PAR DEFAUT : '.$plaintextPassword);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());  
            $this->addFlash('error', TypeGenericMessage::RESET_MESSAGE_FAILED);
        }
        return $this->redirectToRoute('administrateur_index');
    }

}
