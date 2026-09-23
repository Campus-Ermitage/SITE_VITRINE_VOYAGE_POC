<?php

namespace App\Repository;

use App\Entity\Theme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Theme>
 */
class ThemeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Theme::class);
    }

    public function findOneOrCreate(EntityManagerInterface $em, string $libelle): Theme
    {
        $theme = $this->findOneBy(['libelle' => $libelle]);
        if ($theme) {
            return $theme;
        }

        $theme = (new Theme())->setLibelle($libelle);
        $em->persist($theme);

        return $theme;
    }
}
