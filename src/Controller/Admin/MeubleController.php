<?php

namespace App\Controller\Admin;

use App\Entity\Meuble;
use App\Form\MeubleType;
use App\Repository\CategorieRepository;
use App\Repository\MeubleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
final class MeubleController extends AbstractController
{
    

#[Route('/meuble', name: 'meuble_index', methods: ['GET'])]
public function index(
    MeubleRepository $meubleRepository, 
    CategorieRepository $categorieRepository, 
    Request $request
): Response {
    $page = $request->query->getInt('page', 1);
    $limit = 10;
    $search = $request->query->get('search', '');
    $categorieId = $request->query->get('categorie');

    $qb = $meubleRepository->createQueryBuilder('m')->orderBy('m.createdAt', 'DESC');

    if ($search) {
        $qb->andWhere('m.nom LIKE :search OR m.description LIKE :search')
           ->setParameter('search', '%' . $search . '%');
    }
    if ($categorieId) {
        $qb->andWhere('m.categorie = :cat')->setParameter('cat', $categorieId);
    }

    $countQb = clone $qb;
    $countQb->select('COUNT(m.id)');
    $total = (int) $countQb->getQuery()->getSingleScalarResult();
    $pages = ceil($total / $limit);

    $meubles = $qb->setFirstResult(($page - 1) * $limit)
                  ->setMaxResults($limit)
                  ->getQuery()
                  ->getResult();

    return $this->render('admin/meuble/index.html.twig', [
        'meubles' => $meubles,
        'categories' => $categorieRepository->findAll(), 
        'search' => $search,
        'categorieId' => $categorieId,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
    ]);
}

    #[Route('/meuble/new', name: 'meuble_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $meuble = new Meuble();
        $form = $this->createForm(MeubleType::class, $meuble);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('kernel.project_dir').'/public/uploads/meubles',
                        $newFilename
                    );
                    $meuble->setImage('uploads/meubles/'.$newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image : '.$e->getMessage());
                }
            }

            $meuble->setCreatedAt(new \DateTimeImmutable());
            $meuble->setSlug($slugger->slug($meuble->getNom())->lower());
            
            $entityManager->persist($meuble);
            $entityManager->flush();

            return $this->redirectToRoute('admin_meuble_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/meuble/new.html.twig', [
            'meuble' => $meuble,
            'form' => $form,
        ]);
    }
    #[Route('/meuble/{id}', name: 'meuble_show', methods: ['GET'])]
    public function show(Meuble $meuble): Response
    {
        return $this->render('admin/meuble/show.html.twig', [
            'meuble' => $meuble,
        ]);
    }

    #[Route('/meuble/{id}/edit', name: 'meuble_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Meuble $meuble, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(MeubleType::class, $meuble);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                // Suppression de l'ancien fichier si existant
                $oldImage = $meuble->getImage();
                if ($oldImage && file_exists($this->getParameter('kernel.project_dir').'/public/'.$oldImage)) {
                    unlink($this->getParameter('kernel.project_dir').'/public/'.$oldImage);
                }

                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('kernel.project_dir').'/public/uploads/meubles',
                    $newFilename
                );
                $meuble->setImage('uploads/meubles/'.$newFilename);
            }

            $meuble->setSlug($slugger->slug($meuble->getNom())->lower());
            $entityManager->flush();

            $this->addFlash('success', 'Meuble modifié avec succès.');
            return $this->redirectToRoute('admin_meuble_index');
        }

        return $this->render('admin/meuble/edit.html.twig', [
            'meuble' => $meuble,
            'form' => $form,
        ]);
    }

    #[Route('/meuble/{id}', name: 'meuble_delete', methods: ['POST'])]
    public function delete(Request $request, Meuble $meuble, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$meuble->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($meuble);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_meuble_index', [], Response::HTTP_SEE_OTHER);
    }
}