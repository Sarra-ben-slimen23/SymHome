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

/*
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
    }*/
  #[Route('/meubles', name: 'app_meuble_index')]
public function index(
    MeubleRepository $meubleRepository,
    CategorieRepository $categorieRepository,
    Request $request
): Response {
    //  Récupérer les paramètres GET (avec valeurs par défaut)
    $searchTerm = $request->query->get('search', '');
    $categorieId = $request->query->get('categorie', null); // ⚠️ null si vide
    $page = max(1, (int) $request->query->get('page', 1)); // Au moins 1
    $itemsPerPage = 12; // Nombre de produits par page
    
    //  Appel de la méthode de filtrage avec pagination
    $result = $meubleRepository->findAllWithFiltersPaginated($searchTerm, $categorieId, $page, $itemsPerPage);
    $meubles = $result['meubles'];
    $totalItems = $result['total'];
    
    // Calculer le nombre de pages
    $totalPages = ceil($totalItems / $itemsPerPage);
    
    // Vérifier que la page demandée n'est pas hors limites
    if ($page > $totalPages && $totalPages > 0) {
        return $this->redirectToRoute('app_meuble_index', array_merge(
            $request->query->all(),
            ['page' => $totalPages]
        ));
    }
    
    // Récupérer toutes les catégories pour le select du filtre
    $categories = $categorieRepository->findAll();
    
    return $this->render('meuble/index.html.twig', [
        'meubles' => $meubles,
        'categories' => $categories,
        'searchTerm' => $searchTerm,
        'categorieId' => $categorieId,
        'currentPage' => $page,
        'totalPages' => $totalPages,
        'totalItems' => $totalItems,
        'itemsPerPage' => $itemsPerPage,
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