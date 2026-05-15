<?php

namespace App\Controller\Admin;

use App\Repository\CommandeRepository;
use App\Repository\MeubleRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/', name: 'dashboard')]
    public function index(
        CommandeRepository $commandeRepo,
        MeubleRepository $meubleRepo,
        UserRepository $userRepo
    ): Response {
        // 1. Chiffre d'affaires (commandes complétées)
        $ca = $commandeRepo->getChiffreAffaires();

        // 2. Nombre total de clients
        $nbClients = $userRepo->count([]);

        // 3. Meuble le plus vendu
        $bestSeller = $meubleRepo->findBestSellingMeuble();

        // 4. Ventes mensuelles pour le graphique
        $monthlySales = $commandeRepo->findMonthlySales();

        return $this->render('admin/dashboard/index.html.twig', [
            'ca' => $ca,
            'nbClients' => $nbClients,
            'bestSeller' => $bestSeller,
            'monthlySales' => $monthlySales,
        ]);
    }
}