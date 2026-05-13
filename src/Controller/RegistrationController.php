<?php
// src/Controller/RegistrationController.php
namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Service\EmailService; // ← Ajouter cet import
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        EmailService $emailService 
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // 🔐 Hasher le mot de passe
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // 🔑 Générer un token unique
            $user->setEmailVerificationToken(Uuid::v4()->toRfc4122());
            $user->setIsVerified(false);
            $user->setRoles(['ROLE_USER']);
            $user->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($user);
            $entityManager->flush();

            //  ENVOYER L'EMAIL DE CONFIRMATION
            try{
                $emailService->sendConfirmationEmail($user);
                 $this->addFlash('success', 'Compte créé ! Un email de confirmation vous a été envoyé.');
            }catch(\Exception $e){
                 $this->addFlash('error', 'Erreur envoi email: ' . $e->getMessage());
            }
            

           
            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    //  Route de vérification de l'email
    #[Route('/verify-email/{token}', name: 'app_verify_email')]
    public function verifyUserEmail(
        string $token,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $entityManager->getRepository(User::class)->findOneBy(['emailVerificationToken' => $token]);

        if (!$user) {
            $this->addFlash('error', 'Lien de vérification invalide ou expiré.');
            return $this->redirectToRoute('app_register');
        }

        $user->setIsVerified(true);
        $user->setEmailVerificationToken(null);
        $entityManager->flush();

        $this->addFlash('success', ' Email vérifié ! Vous pouvez maintenant vous connecter.');
        return $this->redirectToRoute('app_login');
    }
}