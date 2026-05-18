<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use App\Service\CommandeService;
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
        $commandes = $commandeRepository->findBy([], [
            'createdAt' => 'DESC'
        ]);

        return $this->render('admin/commande/index.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    #[Route('/commande/{id}', name: 'commande_show', methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('admin/commande/show.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/commande/{id}/statut', name: 'commande_update_statut', methods: ['POST'])]
    public function updateStatut(
        Request $request,
        Commande $commande,
        CommandeService $commandeService
    ): Response {

        // Vérification CSRF
        if (
            !$this->isCsrfTokenValid(
                'update_statut_' . $commande->getId(),
                $request->request->get('_token')
            )
        ) {
            $this->addFlash('error', 'Erreur de sécurité.');

            return $this->redirectToRoute('admin_commande_show', [
                'id' => $commande->getId()
            ]);
        }

        $newStatut = $request->request->get('statut');
        $currentStatut = $commande->getStatut();

        /**
         * RÈGLES :
         *
         * en_attente_paiement
         * -> admin ne peut rien faire
         *
         * en_cours_livraison
         * -> admin peut seulement demander la confirmation client
         *
         * complétée
         * -> aucune modification
         */

        // COMMANDE NON PAYÉE
        if ($currentStatut === 'en_attente_paiement') {

            $this->addFlash(
                'warning',
                'Impossible de modifier une commande en attente de paiement.'
            );

            return $this->redirectToRoute('admin_commande_show', [
                'id' => $commande->getId()
            ]);
        }

        // COMMANDE EN LIVRAISON
        if ($currentStatut === 'en_cours_livraison') {

            if ($newStatut !== 'complétée') {

                $this->addFlash(
                    'error',
                    'Une commande en cours de livraison peut seulement devenir complétée.'
                );

                return $this->redirectToRoute('admin_commande_show', [
                    'id' => $commande->getId()
                ]);
            }

            $commandeService->envoyerEmailConfirmationReception($commande);

            $this->addFlash(
                'success',
                'Email de confirmation envoyé au client. Le statut passera à complétée après sa confirmation.'
            );

            return $this->redirectToRoute('admin_commande_show', [
                'id' => $commande->getId()
            ]);
        }

        // DÉJÀ TERMINÉE
        if ($currentStatut === 'complétée') {

            $this->addFlash(
                'info',
                'Cette commande est déjà complétée.'
            );
        }

        return $this->redirectToRoute('admin_commande_show', [
            'id' => $commande->getId()
        ]);
    }
}
