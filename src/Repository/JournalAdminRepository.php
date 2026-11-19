<?php

namespace App\Repository;

use App\Entity\JournalAdmin;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JournalAdmin>
 */
class JournalAdminRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JournalAdmin::class);
    }

    /** @return JournalAdmin[] les plus récentes d'abord */
    public function findRecents(int $limite = 200): array
    {
        return $this->createQueryBuilder('j')
            ->orderBy('j.dateAction', 'DESC')
            ->addOrderBy('j.id', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    /**
     * Dernier traitement (validation / refus) de chaque demande, indexé par id de demande.
     *
     * @return array<int, JournalAdmin>
     */
    public function derniersTraitementsDemandes(): array
    {
        $entrees = $this->createQueryBuilder('j')
            ->andWhere('j.cibleType = :type')
            ->andWhere('j.action IN (:actions)')
            ->setParameter('type', JournalAdmin::CIBLE_DEMANDE)
            ->setParameter('actions', [JournalAdmin::ACTION_DEMANDE_VALIDEE, JournalAdmin::ACTION_DEMANDE_REFUSEE])
            ->orderBy('j.dateAction', 'ASC')
            ->addOrderBy('j.id', 'ASC')
            ->getQuery()
            ->getResult();

        $parDemande = [];
        foreach ($entrees as $entree) {
            $parDemande[$entree->getCibleId()] = $entree; // la plus récente écrase les précédentes
        }

        return $parDemande;
    }
}
