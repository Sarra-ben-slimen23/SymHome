<?php

namespace App\Controller\Client;

use App\Entity\Meuble;
use App\Service\PanierService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier', name: 'panier_')]
#[IsGranted('ROLE_USER')]
class PanierController extends AbstractController
{
    public function __construct(
        private PanierService $panierService,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $panier = $this->panierService->getPanier();

        return $this->render('client/Panier/index.html.twig', [
            'panier' => $panier,
        ]);
    }

    #[Route('/ajouter/{id}', name: 'ajouter', methods: ['POST'])]
    public function ajouter(Meuble $meuble, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier_ajouter_' . $meuble->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Action non autorisée.');
            return $this->redirectToRoute('app_meuble_show', ['id' => $meuble->getId()]); // ✅ CORRIGÉ : $meuble->getId()
        }

        $quantite = max(1, (int) $request->request->get('quantite', 1));

        if ($meuble->getStock() <= 0) {
            $this->addFlash('warning', 'Ce meuble est en rupture de stock.');
            return $this->redirectToRoute('app_meuble_show', ['id' => $meuble->getId()]); // ✅ CORRIGÉ : $meuble->getId()
        }

        $this->panierService->ajouterArticle($meuble, $quantite);
        $this->addFlash('success', '"' . $meuble->getNom() . '" a été ajouté à votre panier.');

        return $this->redirectToRoute('panier_index');
    }

    #[Route('/modifier/{itemId}', name: 'modifier', methods: ['POST'])]
    public function modifier(int $itemId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier_modifier_' . $itemId, $request->request->get('_token'))) { // ✅ CORRIGÉ : $request->request
            $this->addFlash('danger', 'Action non autorisée.');
            return $this->redirectToRoute('panier_index');
        }

        $quantite = (int) $request->request->get('quantite', 1);
        $this->panierService->modifierQuantite($itemId, $quantite);

        return $this->redirectToRoute('panier_index');
    }

    #[Route('/supprimer/{itemId}', name: 'supprimer', methods: ['POST'])]
    public function supprimer(int $itemId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier_supprimer_' . $itemId, $request->request->get('_token'))) { // ✅ CORRIGÉ : $request->request
            $this->addFlash('danger', 'Action non autorisée.');
            return $this->redirectToRoute('panier_index');
        }

        $this->panierService->supprimerArticle($itemId);
        $this->addFlash('success', 'Article supprimé du panier.');

        return $this->redirectToRoute('panier_index');
    }

    #[Route('/vider', name: 'vider', methods: ['POST'])]
    public function vider(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier_vider', $request->request->get('_token'))) { // ✅ CORRIGÉ : $request->request->get()
            $this->addFlash('danger', 'Action non autorisée.');
            return $this->redirectToRoute('panier_index');
        }

        $this->panierService->viderPanier();
        $this->addFlash('success', 'Votre panier a été vidé.');

        return $this->redirectToRoute('panier_index');
    }
}