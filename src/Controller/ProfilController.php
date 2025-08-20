<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Entity\TypeProfil;
use App\Types\TypeSQLOperators;
use App\Services\GenericManager;
use App\Services\AppActionRecorder;
use App\Services\PaginationManager;
use App\Repository\ProfilRepository;
use App\Attributes\MethodDescription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProfilController extends AbstractController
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
        $repo = $this->em->getRepository(Profil::class);
        if($repo instanceof ProfilRepository){
            return $repo;
        }
    }

    #[Route('/profil', name: 'profil_index')]
    #[MethodDescription(name: '', description: 'GERER LES PROFILS')]
    public function index(Request $request): Response
    {
        $this->actionrecorder->recordAction();
        $search_code = null;
        $search_libelle = null;
        $search_description = null;
        $criteria = [];
        $search = "no";
        if($request->isMethod('POST')){
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->request->get('page'));
            $search_code = $request->request->get('search_code');
            $search_libelle = $request->request->get('search_libelle');
            $search_description = $request->request->get('search_description');
            if($search_code != ""){ $criteria["code"] = ['value' => $search_code, 'operator' => TypeSQLOperators::LIKE]; }
            if($search_libelle != ""){ $criteria["libelle"] = ['value' => $search_libelle, 'operator' => TypeSQLOperators::LIKE]; }
            if($search_description != ""){ $criteria["description"] = ['value' => $search_description, 'operator' => TypeSQLOperators::LIKE]; }
            $data = $this->genericManager->search(Profil::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
            $search = "yes";
        }else{
            $currentPage = $this->paginationManager->getPaginationCurrentPage($request->query->get('page'));
            $data = $this->genericManager->list(Profil::class, $criteria, ['libelle' => 'ASC'], $currentPage, PaginationManager::PAGINATION_ITEMS_PER_PAGE);
        }
        $paginateData = $this->paginationManager->paginateData($data, $currentPage);
        $typesProfils = $this->genericManager->findAll(TypeProfil::class, ['libelle' => 'ASC'], ['actif' => ['operator' => TypeSQLOperators::EQUAL,'value' => true]]);
        return $this->render('profil/index.html.twig', [
            'controller_name' => 'ProfilController',
            'data' => $paginateData['items'],
            'pagination' => $paginateData['pagination'],
            'search' => $search,
            'typesProfils' => $typesProfils,
            'entity' => 'Profil',
            'menuParent' => 'Habilitation',
            'menuChild' => 'Profil',
            'mainPageTitle' => 'Profil',
            'mainPageSubtitle' => 'Profil'
        ]);
    }
}
