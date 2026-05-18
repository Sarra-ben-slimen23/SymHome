<?php

namespace App\Controller\Client;

use App\Entity\Commande;
use App\Entity\User;
use App\Form\PaiementType;
use App\Repository\CommandeRepository;
use App\Service\CommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/paiement', name: 'paiement_')]
#[IsGranted('ROLE_USER')]
class PaiementController extends AbstractController
{
    public function __construct(
        private CommandeRepository     $commandeRepository,
        private EntityManagerInterface $em,
        private CommandeService        $commandeService, // ✅ AJOUTÉ pour l'email
    ) {}

    /**
     * Formulaire de paiement par carte.
     * La commande existe déjà en BDD avec statut "en_attente".
     * Ici on valide le paiement → statut passe à "complétée" → email envoyé.
     */
    #[Route('/checkout/{id}', name: 'checkout', methods: ['GET', 'POST'])]
    public function checkout(int $id, Request $request): Response
    {
        $commande = $this->getCommandeSecurisee($id);

        // Commande déjà payée → rediriger vers confirmation
        if ($commande->getStatut() === 'complétée') {
            $this->addFlash('info', 'Cette commande a déjà été payée.');
            return $this->redirectToRoute('commande_confirmation', ['id' => $id]);
        }

        $form = $this->createForm(PaiementType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ── Simulation du paiement ──────────
            $commande->setStatut('en_cours_livraison'); // ou 'complétée' selon votre workflow
            $this->em->flush();

            // ✅ Envoi de l'email de confirmation
            $this->commandeService->envoyerEmailConfirmation($commande);

            $this->addFlash('success', 'Paiement accepté ! Merci pour votre commande.');

            // ✅ REDIRECTION VERS "MES COMMANDES" (historique)
            return $this->redirectToRoute('commande_historique');
        }

        return $this->render('client/paiement/checkout.html.twig', [
            'commande' => $commande,
            'form'     => $form->createView(),
        ]);
    }

    /**
     * Page annulation : l'utilisateur revient en arrière depuis le formulaire.
     * La commande reste en "en_attente", il peut réessayer.
     */
    #[Route('/annule/{id}', name: 'annule', methods: ['GET'])]
    public function annule(int $id): Response
    {
        $commande = $this->getCommandeSecurisee($id);

        return $this->render('client/paiement/annule.html.twig', [
            'commande' => $commande,
        ]);
    }

    private function getCommandeSecurisee(int $id): Commande
    {
        /** @var User $user */
        $user = $this->getUser();

        $commande = $this->commandeRepository->findOneBy([
            'id'   => $id,
            'user' => $user,
        ]);

        if (!$commande) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        return $commande;
    }
}