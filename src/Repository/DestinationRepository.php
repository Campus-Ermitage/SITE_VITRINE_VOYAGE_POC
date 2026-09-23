<?php

namespace App\Repository;

use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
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

    /** Réutilise la destination existante (même ville) ou en crée une nouvelle. */
    public function findOneOrCreate(EntityManagerInterface $em, string $ville, ?string $region): Destination
    {
        $destination = $this->findOneBy(['ville' => $ville]);
        if ($destination) {
            return $destination;
        }

        $destination = (new Destination())->setVille($ville)->setRegion($region);
        $em->persist($destination);

        return $destination;
    }
}
