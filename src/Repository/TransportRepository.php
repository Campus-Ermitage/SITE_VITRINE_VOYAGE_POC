<?php

namespace App\Repository;

use App\Entity\Transport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Transport>
 */
class TransportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Transport::class);
    }

    public function findOneOrCreate(EntityManagerInterface $em, string $libelle): Transport
    {
        $transport = $this->findOneBy(['libelle' => $libelle]);
        if ($transport) {
            return $transport;
        }

        $transport = (new Transport())->setLibelle($libelle);
        $em->persist($transport);

        return $transport;
    }
}
