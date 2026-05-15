<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
final class CategorieController extends AbstractController
{
    #[Route('/categorie', name: 'categorie_index', methods: ['GET'])]
    public function index(
        Request $request,
        CategorieRepository $categorieRepository
    ): Response
    {
        // récupération du texte recherché
        $search = $request->query->get('search');

        // si recherche existe
        if ($search) {

            $categories = $categorieRepository
                ->createQueryBuilder('c')
                ->where('c.nom LIKE :search')
                ->setParameter('search', '%' . $search . '%')
                ->orderBy('c.id', 'DESC')
                ->getQuery()
                ->getResult();

        } else {

            // sinon afficher tout
            $categories = $categorieRepository->findBy([], ['id' => 'DESC']);

        }

        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    #[Route('/categorie/new', name: 'categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Générer le slug automatiquement
            $categorie->setSlug($slugger->slug($categorie->getNom())->lower());
            
            $entityManager->persist($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie créée avec succès.');
            return $this->redirectToRoute('admin_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/categorie/new.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/categorie/{id}', name: 'categorie_show', methods: ['GET'])]
    public function show(Categorie $categorie): Response
    {
        return $this->render('admin/categorie/show.html.twig', [
            'categorie' => $categorie,
        ]);
    }

    #[Route('/categorie/{id}/edit', name: 'categorie_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Categorie $categorie, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Mettre à jour le slug si le nom a changé
            $categorie->setSlug($slugger->slug($categorie->getNom())->lower());
            
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie modifiée avec succès.');
            return $this->redirectToRoute('admin_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/categorie/edit.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/categorie/{id}', name: 'categorie_delete', methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
            if (!$categorie->getMeubles()->isEmpty()) {
                $this->addFlash('error', 'Impossible de supprimer : cette catégorie contient encore des meubles.');
            } else {
                $entityManager->remove($categorie);
                $entityManager->flush();
                $this->addFlash('success', 'Catégorie supprimée avec succès.');
            }
        }

        return $this->redirectToRoute('admin_categorie_index', [], Response::HTTP_SEE_OTHER);
    }
}