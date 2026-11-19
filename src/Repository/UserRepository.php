<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    /**
     * Efface définitivement les comptes dont la suppression a été demandée
     * il y a plus de 2 jours (leurs simulations sont supprimées avec : orphanRemoval).
     *
     * @return int nombre de comptes effacés
     */
    public function purgerComptesSupprimes(): int
    {
        $limite = new \DateTimeImmutable('-'.User::DELAI_SUPPRESSION_JOURS.' days');

        /** @var User[] $comptes */
        $comptes = $this->createQueryBuilder('u')
            ->where('u.dateSuppression IS NOT NULL')
            ->andWhere('u.dateSuppression <= :limite')
            ->setParameter('limite', $limite, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getResult();

        $em = $this->getEntityManager();
        foreach ($comptes as $compte) {
            $em->remove($compte);
        }
        $em->flush();

        return \count($comptes);
    }
}
