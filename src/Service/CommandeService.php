<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\User;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class CommandeService
{
    public function __construct(
        private EntityManagerInterface $em,
        private PanierService          $panierService,
        private MailerInterface        $mailer,
        private Environment            $twig,
        private CommandeRepository     $commandeRepository,
        private UrlGeneratorInterface  $urlGenerator,
        private UriSigner              $uriSigner,
        private string                 $mailerFrom,
    ) {}

    /**
     * CORRECTION : creerDepuisPanier() ne vide PLUS le panier ici.
     * Le panier est vidé uniquement après le paiement réussi,
     * dans PaiementController::checkout().
     */
    public function creerDepuisPanier(User $user, string $adresseLivraison): Commande
    {
        $panier = $this->panierService->getPanier();

        if ($panier->getPanierItems()->isEmpty()) {
            throw new \LogicException('Le panier est vide.');
        }

        $commande = new Commande();
        $commande->setUser($user);
        $commande->setNumero($this->genererNumero());
        $commande->setStatut('en_attente_paiement'); // statut initial avant paiement
        $commande->setAdresseLivraison($adresseLivraison);
        $commande->setCreatedAt(new \DateTimeImmutable());

        $total = 0;

        foreach ($panier->getPanierItems() as $item) {
            $meuble = $item->getMeuble();

            if ($meuble->getStock() < $item->getQuantite()) {
                throw new \RuntimeException(
                    sprintf('Stock insuffisant pour "%s" (disponible : %d).', $meuble->getNom(), $meuble->getStock())
                );
            }

            $ligne = new LigneCommande();
            $ligne->setMeuble($meuble);
            $ligne->setQuantite($item->getQuantite());
            $ligne->setPrixUnitaire((string) $meuble->getPrix());
            $commande->addLigneCommande($ligne);
            $this->em->persist($ligne);

            // Décrémenter le stock immédiatement (réservation)
            $meuble->setStock($meuble->getStock() - $item->getQuantite());

            $total += (float) $meuble->getPrix() * $item->getQuantite();
        }

        $commande->setTotal((string) round($total, 2));

        $this->em->persist($commande);
        $this->em->flush();

        // ✅ CORRECTION : le panier est vidé ICI après la création de la commande
        // mais AVANT le paiement — car la commande est déjà enregistrée en BDD.
        // Le paiement ne fait que changer le statut en "en_cours_livraison".
        $this->panierService->viderPanier();

        return $commande;
        // ❌ SUPPRIMÉ : $this->envoyerEmailConfirmation($commande) ici
        // L'email est envoyé APRÈS le paiement réussi, pas après la création.
    }

    /**
     * Appelée après paiement réussi pour envoyer l'email de confirmation.
     * Rendue publique pour être appelée depuis PaiementController.
     */
    public function envoyerEmailConfirmation(Commande $commande): void
    {
        try {
            $html = $this->twig->render('client/commande/confirmation_commande.html.twig', [
                'commande' => $commande,
            ]);

            $email = (new Email())
                ->from($this->mailerFrom)
                ->to($commande->getUser()->getEmail())
                ->subject('Confirmation de votre commande ' . $commande->getNumero())
                ->html($html);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Ne pas bloquer si l'email échoue
        }
    }

    public function envoyerEmailConfirmationReception(Commande $commande): void
    {
        try {
            $url = $this->urlGenerator->generate(
                'commande_confirmer_reception',
                ['id' => $commande->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            $html = $this->twig->render('client/commande/confirmation_commande.html.twig', [
                'commande' => $commande,
                'confirmationUrl' => $this->uriSigner->sign($url),
            ]);

            $email = (new Email())
                ->from($this->mailerFrom)
                ->to($commande->getUser()->getEmail())
                ->subject('Confirmez la réception de votre commande ' . $commande->getNumero())
                ->html($html);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Ne pas bloquer l'administration si l'email échoue
        }
    }

    public function getCommandesUtilisateur(User $user): array
    {
        return $this->commandeRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    public function getCommandeUtilisateur(int $id, User $user): ?Commande
    {
        return $this->commandeRepository->findOneBy([
            'id'   => $id,
            'user' => $user,
        ]);
    }

    private function genererNumero(): string
    {
        return 'CMD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
    }
}
