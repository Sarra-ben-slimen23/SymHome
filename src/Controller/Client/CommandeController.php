<?php

namespace App\Controller\Client;

use App\Entity\User;
use App\Form\CommandeType;
use App\Repository\CommandeRepository;
use App\Service\CommandeService;
use App\Service\PanierService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commande', name: 'commande_')]
#[IsGranted('ROLE_USER')]
class CommandeController extends AbstractController
{
    public function __construct(
        private CommandeService $commandeService,
        private PanierService   $panierService,
    ) {}

    /**
     * Récapitulatif + formulaire adresse → crée la commande en BDD
     * puis redirige vers le paiement.
     */
    #[Route('/recapitulatif', name: 'recapitulatif', methods: ['GET', 'POST'])]
    public function recapitulatif(Request $request): Response
    {
        $panier = $this->panierService->getPanier();

        if ($panier->getPanierItems()->isEmpty()) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('panier_index');
        }

        $user         = $this->getCurrentUser();
        $adresseDefaut = method_exists($user, 'getAdresse') ? ($user->getAdresse() ?? '') : '';

        $form = $this->createForm(CommandeType::class, ['adresseLivraison' => $adresseDefaut]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $adresse  = $form->get('adresseLivraison')->getData();
                $commande = $this->commandeService->creerDepuisPanier($user, $adresse);

                // ✅ CORRECTION : on redirige vers le PAIEMENT, pas vers une confirmation.
                // La confirmation ne vient qu'après le paiement réussi.
                return $this->redirectToRoute('paiement_checkout', ['id' => $commande->getId()]);

            } catch (\RuntimeException $e) {
                $this->addFlash('danger', $e->getMessage());
            } catch (\LogicException $e) {
                $this->addFlash('warning', $e->getMessage());
                return $this->redirectToRoute('panier_index');
            }
        }

        return $this->render('client/commande/recapitulatif.html.twig', [
            'panier' => $panier,
            'form'   => $form->createView(),
        ]);
    }

    /**
     * CORRECTION : cette page est maintenant réservée à la confirmation
     * APRÈS paiement réussi. Elle est appelée depuis PaiementController.
     */
    #[Route('/confirmation/{id}', name: 'confirmation', methods: ['GET'])]
    public function confirmation(int $id): Response
    {
        $commande = $this->commandeService->getCommandeUtilisateur($id, $this->getCurrentUser());

        if (!$commande) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Sécurité : seule une commande payée peut afficher cette page
        if ($commande->getStatut() === 'en_attente_paiement') {
            return $this->redirectToRoute('paiement_checkout', ['id' => $id]);
        }

        return $this->render('client/commande/confirmation.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/historique', name: 'historique', methods: ['GET'])]
    public function historique(): Response
    {
        $commandes = $this->commandeService->getCommandesUtilisateur($this->getCurrentUser());

        return $this->render('client/commande/historique.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    #[Route('/detail/{id}', name: 'detail', methods: ['GET'])]
    public function detail(int $id): Response
    {
        $commande = $this->commandeService->getCommandeUtilisateur($id, $this->getCurrentUser());

        if (!$commande) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Optionnel : rediriger si la commande est déjà payée
        // if ($commande->getStatut() === 'complétée') {
        //     return $this->redirectToRoute('commande_confirmation', ['id' => $id]);
        // }

        return $this->render('client/commande/detail.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/confirmer-reception/{id}', name: 'confirmer_reception', methods: ['GET'])]
    public function confirmerReception(
        int $id,
        Request $request,
        UriSigner $uriSigner,
        CommandeRepository $commandeRepository,
        EntityManagerInterface $em
    ): Response {
        if (!$uriSigner->checkRequest($request)) {
            throw $this->createAccessDeniedException('Lien de confirmation invalide.');
        }

        $commande = $commandeRepository->find($id);

        if (!$commande) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        if ($commande->getStatut() === 'en_cours_livraison') {
            $commande->setStatut('complétée');
            $em->flush();
            $this->addFlash('success', 'Merci, votre commande est maintenant confirmée comme complétée.');
        } elseif ($commande->getStatut() === 'complétée') {
            $this->addFlash('info', 'Cette commande est déjà complétée.');
        } else {
            $this->addFlash('warning', 'Cette commande doit être payée avant confirmation.');
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
        }

        $user = $this->getCurrentUser();
        if ($commande->getUser()?->getId() !== $user->getId()) {
            return $this->redirectToRoute('commande_historique');
        }

        return $this->redirectToRoute('commande_detail', ['id' => $commande->getId()]);
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
