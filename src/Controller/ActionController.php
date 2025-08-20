<?php

namespace App\Controller;

use App\Entity\Action;
use App\Types\TypeSQLOperators;
use App\Services\GenericManager;
use App\Repository\ActionRepository;
use App\Services\AppActionRecorder;
use App\Services\PaginationManager;
use App\Attributes\MethodDescription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ActionController extends AbstractController
{

    public function __construct(
        private EntityManagerInterface $em,
        private PaginationManager $paginationManager,
        private AppActionRecorder $actionrecorder,
        private GenericManager $genericManager
    )
    {

    }

    public function getEntityRepository(){
        $repo = $this->em->getRepository(Action::class);
        if($repo instanceof ActionRepository){
            return $repo;
        }
    }

    #[Route('/action', name: 'action_index')]
    #[MethodDescription(name: '', description: 'GERER LES ACTIONS')]
    public function index(Request $request): Response
    {
        $this->actionrecorder->recordAction();
        $search_libelle = null;
        $search_description = null;
        $criteria = [];
        $search = "no";
        if($request->isMethod('POST')){
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->request->get('page'));
            $search_libelle = $request->request->get('search_libelle');
            $search_description = $request->request->get('search_description');
            if($search_libelle != ""){ $criteria["libelle"] = ['value' => $search_libelle, 'operator' => TypeSQLOperators::LIKE]; }
            if($search_description != ""){ $criteria["description"] = ['value' => $search_description, 'operator' => TypeSQLOperators::LIKE]; }
            $data = $this->genericManager->search(Action::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
            $search = "yes";
        }else{
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->query->get('page'));
            $data = $this->genericManager->list(Action::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
        }
        $paginateData = $this->paginationManager->paginateData($data, $currentPage);
        return $this->render('action/index.html.twig', [
            'controller_name' => 'ActionController',
            'data' => $paginateData['items'],
            'pagination' => $paginateData['pagination'],
            'search' => $search,
            'entity' => 'Action',
            'menuParent' => 'Habilitation',
            'menuChild' => 'Action',
            'mainPageTitle' => 'Action',
            'mainPageSubtitle' => 'Action'
        ]);
    }
}
