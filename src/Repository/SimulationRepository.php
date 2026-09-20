<?php

namespace App\Repository;

use App\Entity\Simulation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Simulation>
 */
class SimulationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Simulation::class);
    }

    /** @return Simulation[] */
    public function findByUserOrderedByDate(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return Simulation[] */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('s')
            ->orderBy('s.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
