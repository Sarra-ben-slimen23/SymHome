<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

<<<<<<< HEAD
=======
    
    public function getChiffreAffaires(): float 
{
    return (float) ($this->createQueryBuilder('c')
        ->select('SUM(c.total)')
        ->where('c.statut = :statut')
        ->setParameter('statut', 'complétée')
        ->getQuery()
        ->getSingleScalarResult() ?: 0);
}

public function findMonthlySales(): array 
{
    return $this->createQueryBuilder('c')
        ->select("SUBSTRING(c.createdAt, 1, 7) AS month, SUM(c.total) AS total")
        ->where('c.statut = :statut')
        ->setParameter('statut', 'complétée')
        ->groupBy('month')
        ->orderBy('month', 'ASC')
        ->getQuery()
        ->getResult();
}
>>>>>>> ac0f729 (Espace admin + securité espace admin)
    //    /**
    //     * @return Commande[] Returns an array of Commande objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Commande
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
