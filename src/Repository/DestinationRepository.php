<?php

namespace App\Repository;

use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
class DestinationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Destination::class);
    }

    /**
     * Régions distinctes présentes dans la table `destination`, triées par ordre alphabétique.
     *
     * @return string[]
     */
    public function findRegions(): array
    {
        $lignes = $this->createQueryBuilder('d')
            ->select('DISTINCT d.region')
            ->where('d.region IS NOT NULL')
            ->andWhere("d.region <> ''")
            ->orderBy('d.region', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($lignes, 'region');
    }
}
