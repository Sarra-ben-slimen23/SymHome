<?php

namespace App\Controller;

use App\Entity\Meuble;
use App\Repository\CategorieRepository;
use App\Repository\MeubleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class MeubleController extends AbstractController
{
    #[Route('/meubles', name: 'app_meuble_index')]
    public function index(
        MeubleRepository $meubleRepository,
        CategorieRepository $categorieRepository,
        Request $request
    ): Response {
        // Récupérer le terme de recherche
        $searchTerm = $request->query->get('search', '');
        
        // Récupérer l'ID de la catégorie filtrée
        $categorieId = $request->query->get('categorie', '');
        
        // Récupérer tous les meubles (avec filtres)
        $meubles = $meubleRepository->findAllWithFilters($searchTerm, $categorieId);
        
        // Récupérer toutes les catégories pour le filtre
        $categories = $categorieRepository->findAll();
        
        return $this->render('meuble/index.html.twig', [
            'meubles' => $meubles,
            'categories' => $categories,
            'searchTerm' => $searchTerm,
            'categorieId' => $categorieId,
        ]);
    }

    #[Route('/meubles/{id}', name: 'app_meuble_show', methods: ['GET'])]
    public function show(Meuble $meuble): Response
    {
        return $this->render('meuble/show.html.twig', [
            'meuble' => $meuble,
        ]);
    }

  
}