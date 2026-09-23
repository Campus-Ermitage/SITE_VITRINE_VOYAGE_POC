<?php

namespace App\Repository;

use App\Entity\TypeVoyageur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeVoyageur>
 */
class TypeVoyageurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TypeVoyageur::class);
    }

    public function findOneOrCreate(EntityManagerInterface $em, string $libelle): TypeVoyageur
    {
        $type = $this->findOneBy(['libelle' => $libelle]);
        if ($type) {
            return $type;
        }

        $type = (new TypeVoyageur())->setLibelle($libelle);
        $em->persist($type);

        return $type;
    }
}
