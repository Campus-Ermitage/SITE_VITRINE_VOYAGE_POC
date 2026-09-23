<?php

namespace App\Repository;

use App\Entity\TypeActivite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeActivite>
 */
class TypeActiviteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TypeActivite::class);
    }

    public function findOneOrCreate(EntityManagerInterface $em, string $libelle): TypeActivite
    {
        $type = $this->findOneBy(['libelle' => $libelle]);
        if ($type) {
            return $type;
        }

        $type = (new TypeActivite())->setLibelle($libelle);
        $em->persist($type);

        return $type;
    }
}
