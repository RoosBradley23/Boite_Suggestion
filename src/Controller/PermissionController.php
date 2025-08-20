<?php

namespace App\Controller;

use App\Entity\Action;
use App\Entity\Profil;
use App\Traits\AppTrait;
use App\Entity\Permission;
use Psr\Log\LoggerInterface;
use App\Types\TypeSQLOperators;
use App\Services\GenericManager;
use App\Types\TypeGenericMessage;
use App\Services\AppActionRecorder;
use App\Services\PaginationManager;
use App\Repository\ProfilRepository;
use App\Attributes\MethodDescription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class PermissionController extends AbstractController
{
    use AppTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private PaginationManager $paginationManager,
        private AppActionRecorder $actionrecorder,
        private GenericManager $genericManager
    )
    {

    }

    public function getEntityRepository(){
        $repo = $this->em->getRepository(Profil::class);
        if($repo instanceof ProfilRepository){
            return $repo;
        }
    }

    #[Route('/permission', name: 'permission_index')]
    #[MethodDescription(name: '', description: 'GERER LES PERMISSIONS')]
    public function index(Request $request): Response
    {
        $this->actionrecorder->recordAction();
        $search_action = null;
        $search_profil = null;
        $search_user = null;
        $criteria = [];
        $search = "no";
        if($request->isMethod('POST')){
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->request->get('page'));
            $search_action = $request->request->get('search_action');
            $search_profil = $request->request->get('search_profil');
            $search_user = $request->request->get('search_user');
            if($search_action != ""){ $criteria["action"] = ['value' => $search_action, 'operator' => TypeSQLOperators::EQUAL]; }
            if($search_profil != ""){ $criteria["profil"] = ['value' => $search_profil, 'operator' => TypeSQLOperators::EQUAL]; }
            if($search_user != ""){ $criteria["user"] = ['value' => $search_user, 'operator' => TypeSQLOperators::EQUAL]; }
            $data = $this->genericManager->search(Permission::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
            $search = "yes";
        }else{
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->query->get('page'));
            $data = $this->genericManager->list(Permission::class, $criteria, ['id' => 'DESC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
        }
        $paginateData = $this->paginationManager->paginateData($data, $currentPage);
        return $this->render('permission/index.html.twig', [
            'controller_name' => 'PermissionController',
            'data' => $paginateData['items'],
            'pagination' => $paginateData['pagination'],
            'search_action' => $search_action,
            'search_profil' => $search_profil,
            'search_user' => $search_user,
            'search' => $search,
            'entity' => 'Permission',
            'menuParent' => 'Habilitation',
            'menuChild' => 'Permission',
            'mainPageTitle' => 'Permission',
            'mainPageSubtitle' => 'Permission'
        ]);
    }

    #[Route('/permission/profil/form/{id}', name: 'permission_profil_update_form')]
    #[MethodDescription(name: '', description: "FORMULAIRE DE MODIFICATION DES PERMISSIONS D'UN PROFIL")]
    public function updateFormProfil(Encryptor $encryptor, $id): Response
    {
        $this->actionrecorder->recordAction();
        $profil = $this->em->getRepository(Profil::class)->find($encryptor->decrypt($id));
        $actions = $this->genericManager->findAll(Action::class, ['libelle' => 'ASC'], ['actif' => ['operator' => TypeSQLOperators::EQUAL,'value' => true]]);
        $oldActions = array_map(function($obj){
            return $obj->getAction()->getId();
        }, $profil->getPermissions()->toArray());
        return $this->render('permission/update_profil.html.twig', [
            'controller_name' => 'ProfilController',
            'profil' => $profil,
            'actions' => $actions,
            'oldActions' => $oldActions,
            'entity' => 'Permission',
            'menuParent' => 'Habilitation',
            'menuChild' => 'Permission',
            'mainPageTitle' => 'Permission',
            'mainPageSubtitle' => 'Permission'
        ]);
    }

    #[Route('/permission/profil/save/{id}', name: 'permission_profil_update')]
    #[MethodDescription(name: '', description: "MODIFIER LES PERMISSIONS D'UN PROFIL")]
    public function updateSaveProfil(Request $request, Encryptor $encryptor, LoggerInterface $logger, $id): Response
    {
        $this->actionrecorder->recordAction();
        try{
            $token = $request->get("token");
            $this->checkFormToken($token);
            $actions = explode(",", $request->get('actions'));
            $profil = $this->em->getRepository(Profil::class)->find($encryptor->decrypt($id));
            foreach($profil->getPermissions()->toArray() as $permission){
                $this->em->remove($permission);
            }
            $this->em->flush();
            foreach($actions as $idAction){
                $action = $this->em->getRepository(Action::class)->find($idAction);
                $permission =  $this->em->getRepository(Permission::class)->findOneBy([
                    "profil" => $profil,
                    "action" => $action
                ]);
                if($permission == null){
                    $obj = new Permission();
                    $obj->setProfil($profil)
                        ->setAction($action);
                    $this->em->persist($obj);
                }
            }
            $this->em->flush();
            $this->addFlash('success', TypeGenericMessage::ADD_MESSAGE_SUCCESS);
        }catch(\Exception $ex){
            $logger->error($ex->getMessage());  
            $this->addFlash('error', TypeGenericMessage::ADD_MESSAGE_FAILED);
        }
        //return $this->redirectToRoute('permission_profil_update_form', ['id' => $id]);
        return $this->redirectToRoute('permission_index');
    }
}
