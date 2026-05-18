<?php

namespace App\Service;

use App\Entity\Meuble;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\User;
use App\Repository\PanierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class PanierService
{
    public function __construct(
        private EntityManagerInterface $em,
        private PanierRepository $panierRepository,
        private RequestStack $requestStack,
        private Security $security,
    ) {}

    public function getPanier(): Panier
    {
        /** @var User|null $user */
        $user = $this->security->getUser();

        if ($user) {
            $panier = $this->panierRepository->findOneBy(['user' => $user]);
            if (!$panier) {
                $panier = $this->getOuCreerPanierUtilisateur($user);
            }
            return $panier;
        }

        return $this->getPanierSession();
    }

    public function ajouterArticle(Meuble $meuble, int $quantite = 1): void
    {
        $panier = $this->getPanier();
        $item = $panier->getItemByMeuble($meuble);

        if ($item) {
            $nouvelleQte = $item->getQuantite() + $quantite;
            if ($nouvelleQte > $meuble->getStock()) {
                $nouvelleQte = $meuble->getStock();
            }
            $item->setQuantite($nouvelleQte);
        } else {
            $item = new PanierItem();
            $item->setMeuble($meuble);
            $item->setQuantite(min($quantite, $meuble->getStock()));
            $panier->addPanierItem($item);
        }

        $panier->setUpdatedAt(new \DateTimeImmutable());
        $this->em->persist($panier);
        $this->em->flush();
    }

    public function modifierQuantite(int $itemId, int $quantite): void
    {
        $panier = $this->getPanier();

        foreach ($panier->getPanierItems() as $item) {
            if ($item->getId() === $itemId) {
                if ($quantite <= 0) {
                    $this->supprimerArticle($itemId);
                    return;
                }
                $qteValide = min($quantite, $item->getMeuble()->getStock());
                $item->setQuantite($qteValide);
                $panier->setUpdatedAt(new \DateTimeImmutable());
                $this->em->flush();
                return;
            }
        }
    }

    public function supprimerArticle(int $itemId): void
    {
        $panier = $this->getPanier();

        foreach ($panier->getPanierItems() as $item) {
            if ($item->getId() === $itemId) {
                $panier->removePanierItem($item);
                $this->em->remove($item);
                $panier->setUpdatedAt(new \DateTimeImmutable());
                $this->em->flush();
                return;
            }
        }
    }

    public function viderPanier(): void
    {
        $panier = $this->getPanier();

        foreach ($panier->getPanierItems() as $item) {
            $panier->removePanierItem($item);
            $this->em->remove($item);
        }

        $panier->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    public function getNombreArticles(): int
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return 0;
        }

        return $this->getPanier()->getNombreArticles();
    }

    // -------------------------------------------------------------------------

    private function getOuCreerPanierUtilisateur(User $user): Panier
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request && $request->hasSession()) {
            $sessionId = $request->getSession()->getId();

            if ($sessionId) {
                $panierSession = $this->panierRepository->findBySessionId($sessionId);
                if ($panierSession) {
                    return $this->fusionnerPanierSession($user, $panierSession);
                }
            }
        }

        // Aucun panier session : créer un panier vide
        $panier = new Panier();
        $panier->setUser($user);
        $this->em->persist($panier);
        $this->em->flush();

        return $panier;
    }

    private function getPanierSession(): Panier
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request || !$request->hasSession()) {
            return new Panier();
        }

        $sessionId = $request->getSession()->getId();
        $panier = $this->panierRepository->findBySessionId($sessionId);

        if (!$panier) {
            $panier = new Panier();
            $panier->setSessionId($sessionId);
            $this->em->persist($panier);
            $this->em->flush();
        }

        return $panier;
    }

    private function fusionnerPanierSession(User $user, Panier $panierSession): Panier
    {
        $panierUser = new Panier();
        $panierUser->setUser($user);
        $this->em->persist($panierUser);

        foreach ($panierSession->getPanierItems() as $item) {
            $nouvelItem = new PanierItem();
            $nouvelItem->setMeuble($item->getMeuble());
            $nouvelItem->setQuantite($item->getQuantite());
            $panierUser->addPanierItem($nouvelItem);
            $this->em->persist($nouvelItem);
        }

        $this->em->remove($panierSession);
        $this->em->flush();

        return $panierUser;
    }
}