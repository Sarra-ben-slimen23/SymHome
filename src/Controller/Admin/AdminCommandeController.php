<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
class AdminCommandeController extends AbstractController
{
    #[Route('/commande', name: 'commande_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        // Trie les commandes de la plus récente à la plus ancienne
        $commandes = $commandeRepository->findBy([], ['createdAt' => 'DESC']);
        
        return $this->render('admin/commande/index.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/commande/{id}', name: 'commande_show', methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('admin/commande/show.html.twig', [
            'commande' => $commande,
        ]);
    }

    // TODO: #[IsGranted('ROLE_ADMIN')]
    #[Route('/commande/{id}/statut', name: 'commande_update_statut', methods: ['POST'])]
    public function updateStatut(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        $newStatut = $request->request->get('statut');
        $allowedStatuts = ['en_attente', 'en_cours', 'complétée'];

        if (in_array($newStatut, $allowedStatuts) && $this->isCsrfTokenValid('update_statut_' . $commande->getId(), $request->request->get('_token'))) {
            $commande->setStatut($newStatut);
            $em->flush();
            $this->addFlash('success', 'Statut de la commande #' . $commande->getNumero() . ' mis à jour.');
        } else {
            $this->addFlash('error', 'Statut invalide ou erreur de sécurité.');
        }

        return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
    }
}