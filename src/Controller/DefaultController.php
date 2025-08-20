<?php

namespace App\Controller;

use App\Traits\AppTrait;
use App\Services\AppActionRecorder;
use App\Attributes\MethodDescription;
use App\Services\AppDBRequestService;
use App\Entity\Membre;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;

class DefaultController extends AbstractController
{
    use AppTrait;
    
    public function __construct(
        private AppActionRecorder $actionrecorder,
        private AppDBRequestService $appDBRequestService,
        private EntityManagerInterface $em
    )
    {

    }

    #[Route('/', name: 'dashboard')]
    #[MethodDescription(name: '', description: "TABLEAU DE BORD")]
    public function index(): Response
    {
        //dd($this->appDBRequestService->view_credits());
        return $this->render('dashboard/dashboard.html.twig', [
            'menuParent' => 'Dashboard',
            'mainPageTitle' => 'Tableau de Bord',
            'mainPageSubtitle' => 'Tableau de Bord'
        ]);
    }

    #[Route('/portail', name: 'portail_dashboard')]
    #[MethodDescription(name: '', description: "TABLEAU DE BORD")]
    public function portailAccess(): Response
    {
        $user = $this->getUser();
        $membre= $this->em->getRepository(Membre::class)->findOneByUser($user);
        $credit=$this->appDBRequestService->view_credits($membre->getId());
        $cotisation=$this->appDBRequestService->view_cotisations($membre->getId());
        $operations_comptes=$this->appDBRequestService->view_operations_comptes($membre->getId());
        return $this->render('portail/portail_dashboard.html.twig', [
            'credit'=>$credit[0],
            'cotisation'=>$cotisation[0],
            'operations_comptes'=>$operations_comptes[0],
            'menuParent' => 'Portail_dashboard',
            'mainPageTitle' => 'Tableau de Bord',
            'mainPageSubtitle' => 'Tableau de Bord'
        ]);
    }
}
