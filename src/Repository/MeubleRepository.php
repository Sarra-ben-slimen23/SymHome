<?php

namespace App\Repository;

use App\Entity\Meuble;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Meuble>
 */
class MeubleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meuble::class);
    }

    public function findBestSellingMeuble(): ?Meuble
    {
        return $this->createQueryBuilder('m')
            ->select('m, SUM(lc.quantite) AS HIDDEN total_qty')
            ->leftJoin('m.ligneCommandes', 'lc')
            ->groupBy('m.id')
            ->orderBy('total_qty', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    //    /**
    //     * @return Meuble[] Returns an array of Meuble objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('m.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Meuble
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }




public function findAllWithFilters(string $searchTerm = '', ?int $categorieId = null): array
{
    $qb = $this->createQueryBuilder('m')
        ->leftJoin('m.categorie', 'c')
        ->addSelect('c');
    
    // Filtre par nom
    if (!empty($searchTerm)) {
        $qb->andWhere('m.nom LIKE :searchTerm')
           ->setParameter('searchTerm', '%' . $searchTerm . '%');
    }
    
    // Filtre par catégorie (seulement si un ID est fourni)
    if ($categorieId !== null) {
        $qb->andWhere('m.categorie = :categorieId')
           ->setParameter('categorieId', $categorieId);
    }
    
    return $qb->getQuery()->getResult();
}

}
