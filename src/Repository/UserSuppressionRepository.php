<?php

namespace App\Repository;

use App\Entity\UserSuppression;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class UserSuppressionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserSuppression::class);
    }

    /** Supprime les traces de plus de 2 jours. */
    public function purgerAnciennes(): void
    {
        $this->createQueryBuilder('s')
            ->delete()
            ->where('s.deletedAt < :limite')
            ->setParameter('limite', new \DateTimeImmutable('-2 days'))
            ->getQuery()
            ->execute();
    }
}