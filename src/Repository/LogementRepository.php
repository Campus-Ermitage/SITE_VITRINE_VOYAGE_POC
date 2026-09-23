<?php

namespace App\Repository;

use App\Entity\Logement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Logement>
 */
class LogementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Logement::class);
    }

    public function findOneOrCreate(EntityManagerInterface $em, string $libelle): Logement
    {
        $logement = $this->findOneBy(['libelle' => $libelle]);
        if ($logement) {
            return $logement;
        }

        $logement = (new Logement())->setLibelle($libelle);
        $em->persist($logement);

        return $logement;
    }
}
