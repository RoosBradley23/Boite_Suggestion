<?php

namespace App\Controller;

use App\Entity\User;
use App\Services\AppActionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class BaseController extends AbstractController
{
    public CONST PAGINATION_ITEMS_PER_PAGE = 50; //itemsPerPage

    public CONST PAGINATION_PAGE_RANGE = 5; //pageRange

    public CONST PAGINATION_PAGE_LIMIT = NULL; //pageLimit NULL: illimité

    public $session;

    public $encryptor;

    public $em;

    public $dmr;

    public function __construct(
        RequestStack $requestStack,
        Encryptor $encryptor,
        EntityManagerInterface $em,
        ManagerRegistry $dmr
    )
    {
        $this->session = $requestStack->getSession();
        $this->encryptor = $encryptor;
        $this->em = $em;
        $this->dmr = $dmr;
    }

    public function getUserSession()
    {
        return $this->session;
    }

    public function getLoggedUser(){
        $user = $this->getUser();
        if($user instanceof User){
            return $user;
        }
        return null;
    }

    public function setUserSessionData($data): void
    {
        foreach($data as $key => $value){
            $this->session->set($key, $value);
        }
    }

    public function getUserSessionData($key)
    {
        return $this->session->get($key);
    }

    public function removeUserSessionData($keys): void
    {
        foreach($keys as $key){
            $this->session->remove($key);
        }
    }
    
    public function decryptValue($value)
    {
        try{
            $object = $this->encryptor->decrypt($value);
            return $object;
        }catch(\Exception $e){
            return null;
        }
    }

    public function deleteAllSpaces($str){
        return str_replace(' ', '', $str);
    }

    public function appDBConnection(){
        return $this->em->getConnection();
    }

    public function myEntityManager(){
        return $this->em;
    }

    public function convertToDatetime($str_date){
        $dt = \DateTime::createFromFormat('d/m/Y', $str_date, new \DateTimezone('Africa/Lome'));
        return $dt;
    }

    function scan_dir($filesDirectory) {
        $ignored = array('.', '..');
        $files = array();    
        foreach (scandir($filesDirectory) as $file) {
            if (in_array($file, $ignored)) continue;
            $files[$file] = filemtime($filesDirectory . '/' . $file);
        }
        //ordonner par date de modification
        arsort($files);
        //formater les dates de dernières modification
        $tab = [];
        foreach($files as $key => $value){
            $tab[$key] = date("d/m/Y H:i:s", $value);
        }
        return $tab;
    }
    
    public function getPreviousPageRoute($request, RouterInterface $router, string $adminHomePath)
    {
        // get the referer, it can be empty!
        $referer = $request->headers->get('referer');
        if (!\is_string($referer) || !$referer) {
          return $adminHomePath;
        }
        // $refererPathInfo = Request::create($referer)->getPathInfo();
        // try to match the path with the application routing
        // $routeInfos = $router->match($referer);
        // get the Symfony route name if it exists
        // $refererRoute = $routeInfos['_route'] ?? $adminHomePath;
        return $referer;
    }

    public function paginateData($data)
    {
        $arr = [
            "totalItems" => array_key_exists('totalItems', $data) ? $data['totalItems'] : null,
            "currentPage" => array_key_exists('currentPage', $data) ? $data['currentPage'] : null,
        ];
        $pagination = $this->appDataPagination($arr, self::PAGINATION_ITEMS_PER_PAGE, self::PAGINATION_PAGE_RANGE, self::PAGINATION_PAGE_LIMIT);
        $items = array_key_exists('items', $data) ? $data['items'] : [];
        return [
            'pagination' => $pagination,
            'items' => $items
        ];
    }

    public function appDataPagination($data, $itemsPerPage, $pageRange, $pageLimit)
    {
        $totalItems = array_key_exists('totalItems', $data) ? (int)$data['totalItems'] : null;
        $currentPage = array_key_exists('currentPage', $data) ? (int)$data['currentPage'] : null;
        return $this->getPaginationData($totalItems, $itemsPerPage, $currentPage, $pageRange, $pageLimit);
    }

    public function getPaginationData(
        ?int $totalCount, //numéro de la page courante (ok - totalItems)
        ?int $numItemsPerPage, //nombre d'éléments à afficher par page (ok - itemsPerPage)
        ?int $currentPageNumber, //nombre de liens affichés dans le menu de pagination (ok - currentPage)
        ?int $pageRange, //nombre total d'éléments (ok - pageRange) 
        ?int $pageLimit //nombre total de pages dans la pagination (ok - pageLimit)
    ): array {
        $pageCount = $this->getPageCount($totalCount, $numItemsPerPage, $pageLimit);
        $current = $currentPageNumber;

        if ($pageCount < $current) {
            $currentPageNumber = $current = $pageCount;
        }

        if ($pageRange > $pageCount) {
            $pageRange = $pageCount;
        }

        $delta = \ceil($pageRange / 2);

        if ($current - $delta > $pageCount - $pageRange) {
            $pages = \range($pageCount - $pageRange + 1, $pageCount);
        } else {
            if ($current - $delta < 0) {
                $delta = $current;
            }

            $offset = $current - $delta;
            $pages = \range($offset + 1, $offset + $pageRange);
        }

        $proximity = \floor($pageRange / 2);

        $startPage = $current - $proximity;
        $endPage = $current + $proximity;

        if ($startPage < 1) {
            $endPage = \min($endPage + (1 - $startPage), $pageCount);
            $startPage = 1;
        }

        if ($endPage > $pageCount) {
            $startPage = \max($startPage - ($endPage - $pageCount), 1);
            $endPage = $pageCount;
        }

        $viewData = [
            'last' => $pageCount,
            'current' => $current,
            'numItemsPerPage' => $numItemsPerPage,
            'first' => 1,
            'pageCount' => $pageCount,
            'totalCount' => $totalCount,
            'pageRange' => $pageRange,
            'startPage' => $startPage,
            'endPage' => $endPage,
        ];

        if ($current > 1) {
            $viewData['previous'] = $current - 1;
        }

        if ($current < $pageCount) {
            $viewData['next'] = $current + 1;
        }

        $viewData['pagesInRange'] = $pages;

        return $viewData;
    }

    public function getPaginationCurrentPage($page)
    {
        if ($page != null && (int)$page != 0) {
            $currentPage = $page;
        } else {
            $currentPage = 1;
        }
        return $currentPage;
    }

    public function getPageCount($totalCount, $numItemsPerPage, $pageLimit): int
    {
        $count = (int) \ceil($totalCount / $numItemsPerPage);

        if (null !== $pageLimit) {
            return \min($count, $pageLimit);
        }

        return $count;
    }
}
