<?php

namespace App\Repository;

use App\Entity\LigneCommande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


/**
 * @extends ServiceEntityRepository<LigneCommande>
 */
class LigneCommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneCommande::class);
    }

//    /**
//     * @return LigneCommande[] Returns an array of LigneCommande objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?LigneCommande
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }



    //  Méthode pour filtrer par recherche + catégorie
    public function findAllWithFilters(?string $searchTerm = '', ?int $categorieId = null): array
    {
        $qb = $this->createQueryBuilder('m');

        // Filtre par terme de recherche (nom du meuble)
        if ($searchTerm) {
            $qb->andWhere('m.nom LIKE :term')
               ->setParameter('term', '%' . $searchTerm . '%');
        }

        // Filtre par catégorie
        if ($categorieId) {
            $qb->andWhere('m.categorie = :categorie')
               ->setParameter('categorie', $categorieId);
        }

        return $qb->getQuery()->getResult();
    }
}
