<?php

namespace App\Controller;

use App\Traits\AppTrait;
use App\Services\GenericManager;
use App\Types\TypeGenericMessage;
use App\Services\AppActionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class GenericManagerController extends AbstractController
{
    use AppTrait;
    
    public function __construct(
        private GenericManager $genericManager,
        private AppActionRecorder $actionrecorder,
        private Encryptor $encryptor,
        private EntityManagerInterface $em
        
    ) {
        $this->genericManager = $genericManager;
        $this->actionrecorder = $actionrecorder;
        $this->em = $em;
        $this->encryptor = $encryptor;
    }

    #[Route('/generic/add/{entity}/{redirectUrl}', methods: ['POST'], name: 'app_generic_add')]
    public function add(Request $request, $entity, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $data = array_filter($request->request->all(), function($key){
            return ($key != 'token');
        }, ARRAY_FILTER_USE_KEY);
        $filesPath = $this->getParameter('files_directory');
        $callService = $this->genericManager->add($entity, $data, $request->files->all(), $filesPath);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }

    #[Route('/generic/update/{entity}/{id}/{redirectUrl}', methods: ['POST'], name: 'app_generic_update')]
    public function update(Request $request, $entity, $id, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $data = array_filter($request->request->all(), function($key){
            return ($key != 'token');
        }, ARRAY_FILTER_USE_KEY);
        $filesPath = $this->getParameter('files_directory');
        $callService = $this->genericManager->update($entity, $id, $data, $request->files->all(), $filesPath);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }

    #[Route('/generic/delete/{entity}/{id}/{redirectUrl}', methods: ['POST'], name: 'app_generic_delete')]
    public function delete(Request $request, $entity, $id, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $callService = $this->genericManager->delete($entity, $id);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }

    #[Route('/generic/enable/{entity}/{id}/{redirectUrl}', methods: ['POST'], name: 'app_generic_enable')]
    public function enable(Request $request, $entity, $id, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $callService = $this->genericManager->enable($entity, $id);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }

    #[Route('/generic/disable/{entity}/{id}/{redirectUrl}', methods: ['POST'], name: 'app_generic_disable')]
    public function disable(Request $request, $entity, $id, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $callService = $this->genericManager->disable($entity, $id);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }

    #[Route('/generic/view/file/{filename}/{redirectUrl}', methods: ['GET'], name: 'app_generic_view_file')]
    public function viewFile($filename, $redirectUrl)
    {
        $decryptFilename = $this->encryptor->decrypt($filename);
        $file = $this->getParameter('files_directory').''.$decryptFilename;
        if(file_exists($file)){
            $response = new BinaryFileResponse($file);
            $response->setContentDisposition(
                ResponseHeaderBag::DISPOSITION_INLINE,
                $decryptFilename
            );
            return $response;
        }else{
            $this->addFlash('error', TypeGenericMessage::VIEW_FILE_MESSAGE_FAILED);
            return $this->redirectToRoute($redirectUrl);
        }
    }

    #[Route('/generic/statut/{entity}/{id}/{statut}/{redirectUrl}', methods: ['POST'], name: 'app_generic_statut')]
    public function statut(Request $request, $entity, $id, $statut, $redirectUrl)
    {
        $token = $request->get("token");
        $this->checkFormToken($token);
        $callService = $this->genericManager->statut($entity, $id, $statut);
        $this->addFlash($callService['status'], $callService['message']);
        return $this->redirectToRoute($redirectUrl);
    }
}
