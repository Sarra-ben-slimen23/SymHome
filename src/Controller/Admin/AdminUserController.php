<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
class AdminUserController extends AbstractController
{
    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/user', name: 'user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        $users = $userRepository->findBy([], ['createdAt' => 'DESC']);
        return $this->render('admin/user/index.html.twig', ['users' => $users]);
    }

    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/user/{id}', name: 'user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user/show.html.twig', ['user' => $user]);
    }

    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/user/{id}/toggle-block', name: 'user_toggle_block', methods: ['POST'])]
    public function toggleBlock(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('toggle_block_' . $user->getId(), $request->request->get('_token'))) {
            // On utilise isVerified comme statut Actif/Bloqué
            $user->setIsVerified(!$user->isVerified());
            $em->flush();
            $status = $user->isVerified() ? 'débloqué' : 'bloqué';
            $this->addFlash('success', "Compte de {$user->getNom()} {$user->getPrenom()} {$status}.");
        }
        return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
    }
}