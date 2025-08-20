<?php

namespace App\Controller;

use App\Entity\TypeProfil;
use App\Types\TypeSQLOperators;
use App\Services\GenericManager;
use App\Repository\TypeProfilRepository;
use App\Services\AppActionRecorder;
use App\Services\PaginationManager;
use App\Attributes\MethodDescription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class TypeProfilController extends AbstractController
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
        $repo = $this->em->getRepository(TypeProfil::class);
        if($repo instanceof TypeProfilRepository){
            return $repo;
        }
    }

    #[Route('/type_profil', name: 'type_profil_index')]
    #[MethodDescription(name: '', description: 'GERER LES TYPES DE PROFILS')]
    public function index(Request $request): Response
    {
        $this->actionrecorder->recordAction();
        $search_code = null;
        $search_libelle = null;
        $criteria = [];
        $search = "no";
        if($request->isMethod('POST')){
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->request->get('page'));
            $search_code = $request->request->get('search_code');
            $search_libelle = $request->request->get('search_libelle');
            if($search_code != ""){ $criteria["code"] = ['value' => $search_code, 'operator' => TypeSQLOperators::LIKE]; }
            if($search_libelle != ""){ $criteria["libelle"] = ['value' => $search_libelle, 'operator' => TypeSQLOperators::LIKE]; }
            $data = $this->genericManager->search(TypeProfil::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
            $search = "yes";
        }else{
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->query->get('page'));
            $data = $this->genericManager->list(TypeProfil::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
        }
        $paginateData = $this->paginationManager->paginateData($data, $currentPage);
        return $this->render('type-profil/index.html.twig', [
            'controller_name' => 'TypeProfilController',
            'data' => $paginateData['items'],
            'pagination' => $paginateData['pagination'],
            'search' => $search,
            'entity' => 'TypeProfil',
            'menuParent' => 'Habilitation',
            'menuChild' => 'TypeProfil',
            'mainPageTitle' => 'Type Profil',
            'mainPageSubtitle' => 'Type Profil',
            'formEntity' => 'Type Profil'
        ]);
    }
}
