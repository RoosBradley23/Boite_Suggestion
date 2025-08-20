<?php

namespace App\Controller;


use App\Entity\User;
use App\Entity\Profil;
use App\Traits\AppTrait;
use App\Traits\UserTrait;
use App\Repository\UserRepository;
use App\Services\AppActionRecorder;
use Symfony\Component\Dotenv\Dotenv;
use App\Attributes\MethodDescription;
use App\Services\AppPasswordGenerator;
use App\Types\TypeGenericMessage;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Nzo\UrlEncryptorBundle\Encryptor\Encryptor;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\RequestStack;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityController extends BaseController
{
    use AppTrait, UserTrait;

    private $actionrecorder;

    public function __construct(
        RequestStack $requestStack,
        Encryptor $encryptor,
        EntityManagerInterface $em,
        ManagerRegistry $dmr,
        AppActionRecorder $actionrecorder
        )
    {
        parent::__construct($requestStack, $encryptor, $em, $dmr);
        $dotenv = new Dotenv();
        $dotenv->load(dirname( __DIR__, 2).'/.env');
        $this->actionrecorder = $actionrecorder;
    }

    public function getEntityRepository(){
        $repo = $this->em->getRepository(User::class);
        if($repo instanceof UserRepository){
            return $repo;
        }
    }

    /**
     * @Route("/login", name="app_login")
     */
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // If the user is logged in, redirect them to their profile page.
        if ($this->getUser()) {
            return $this->redirectToRoute('dashboard');
        }
        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();
        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    /**
     * @Route("/logout", name="app_logout")
     */
    public function logout()
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route('/update/password/form', name: 'app_user_update_password_form')]
    #[MethodDescription(name: '', description: 'FORMULAIRE DE MODIFICATION DU MOT DE PASSE')]
    public function updatePasswordForm()
    {
        //$this->actionrecorder->recordAction();
        return $this->render('security/update-password.html.twig', array(
            'entity' => 'Membre',
            'menuParent' => 'Dashboard',
            'mainPageTitle' => 'Modifier le mot de passe',
            'mainPageSubtitle' => 'Mot de Passe'
        ));
    }

    #[Route('/update/password', name: 'app_user_update_password')]
    #[MethodDescription(name: '', description: 'MODIFIER LE MOT DE PASSE')]
    public function updatePassword(Request $request, UserPasswordHasherInterface $passwordHasher, RouterInterface $router)
    {
        //$this->actionrecorder->recordAction();
        $user = $this->getUser();
        if($user instanceof User){
            $oldPwd = $request->get('oldPassword');
            $newPwd = $request->get('password');
            $confirmNewPwd = $request->get('passwordConfirm');
            if($newPwd != $confirmNewPwd){
                $this->addFlash('error', TypeGenericMessage::UPDATE_PWD_FORCED_NOT_IDENTICAL_MESSAGE);
            }else{
                if (!$passwordHasher->isPasswordValid($user, $oldPwd)) {
                    $this->addFlash('error', TypeGenericMessage::UPDATE_PWD_FORCED_WRONG_OLD_PWD_MESSAGE);
                }else{
                    $hashedPassword = $passwordHasher->hashPassword(
                        $user,
                        $newPwd
                    );
                    $user->setPassword($hashedPassword);
                    $user->setDefaultPasswordUsed(true);
                    $this->em->flush();
                    $this->addFlash('success', TypeGenericMessage::UPDATE_PWD_FORCED_MESSAGE_SUCCESS);
                }
            }
        }
        //$previousRoute = $this->getPreviousPageRoute($request, $router, 'dashboard');
        return $this->redirectToRoute('dashboard');
    }

    // /**
    //  * @Route("/reset/password/form", name="reset_password_form")
    //  * @MethodDescription(name="", description="FORMULAIRE DE DEFINITION D'UN NOUVEAU MOT DE PASSE APRES REINITIALISATION D'UN COMPTE UTILISATEUR")
    //  */
    // public function resetPasswordForm()
    // {
    //     return $this->render('security/reset-password.html.twig', array(
    //         'menuParent' => 'dashboard'
    //     ));
    // }

    // /**
    //  * @Route("/reset/password/save", name="reset_password_save")
    //  * @MethodDescription(name="", description="DEFINIR UN NOUVEAU MOT DE PASSE APRES REINITIALISATION D'UN COMPTE UTILISATEUR")
    //  */
    // public function resetPasswordSave(Request $request, UserPasswordHasherInterface $passwordHasher)
    // {
    //     $user = $this->getUser();
    //     if($user instanceof User){
    //         $oldPwd = $request->get('oldPassword');
    //         $newPwd = $request->get('password');
    //         $confirmNewPwd = $request->get('passwordConfirm');
    //         if($newPwd != $confirmNewPwd){
    //             $this->addFlash('errorNotification', "Les mots de passe ne sont pas identiques.");
    //         }else{
    //             if (!$passwordHasher->isPasswordValid($user, $oldPwd)) {
    //                 $this->addFlash('errorNotification', "Votre ancien mot de passe n'est pas correct.");
    //             }else{
    //                 $hashedPassword = $passwordHasher->hashPassword(
    //                     $user,
    //                     $newPwd
    //                 );
    //                 $user->setPassword($hashedPassword);
    //                 $user->setDefaultPasswordUsed(false);
    //                 $this->em->flush();
    //                 $this->addFlash('successNotification', "Votre mot de passe a bien été modifié.");
    //             }
    //         }
    //     }
    //     return $this->redirectToRoute('dashboard');
    // }

    // /**
    //  * @Route("/users/2fa/{id}/{status}", name="change_2fa_user")
    //  * @MethodDescription(name="", description="ACTIVER OU DESACTIVER LA DOUBLE AUTHENTIFICATION D'UN COMPTE UTILISATEUR")
    //  */
    // public function changeTwoFactAuth($id, $status, Request $request, RouterInterface $router, string $dashboardPath)
    // {
    //     $this->actionrecorder->recordAction();
    //     $user = $this->getEntityRepository()->find($this->decryptValue($id));
    //     if($user instanceof User){
    //         if ($user == null) {
    //             $this->addFlash('errorNotification', "Ce compte n'existe pas.");
    //         } else {
    //             $twoFactAuth = $status == "enabled" ? true : false;
    //             $user->setHasTwoFactorAuth($twoFactAuth);
    //             $this->em->flush();
    //             $message = $status == "enabled" ? "La double authentification est activée pour ce compte" : "La double authentification est désactivée pour ce compte";
    //             $this->addFlash('successNotification', $message);
    //         }
    //     }
    //     $previousRoute = $this->getPreviousPageRoute($request, $router, $dashboardPath);
    //     return $this->redirect($previousRoute);
    //     //return $this->redirectToRoute('app_user_profil');
    // }

    // /**
    //  * @Route("/timeleft_expired", name="app_time_left_expired", options={"expose"=true})
    //  * @MethodDescription(name="", description="DECONNECTER L'UTILISATEUR APRES EXPIRATION DU TEMPS DE LA DOUBLE AUTHENTIFICATION")
    //  */
    // public function timeLeftExpired(): Response
    // {
    //     //$this->addFlash('info', "Veuillez-vous reconnectez, le temps recquis pour saisir le code reçu est expiré.");
    //     return $this->redirectToRoute('app_logout');
    // }
}
