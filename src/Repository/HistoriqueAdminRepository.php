<?php

namespace App\Repository;

use App\Entity\HistoriqueAdmin;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository = la classe qui contient les REQUÊTES de lecture sur l'entité HistoriqueAdmin.
 * Les contrôleurs l'utilisent au lieu d'écrire du SQL : Doctrine construit des requêtes
 * paramétrées, ce qui protège contre les injections SQL.
 *
 * @extends ServiceEntityRepository<HistoriqueAdmin>
 */
class HistoriqueAdminRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        // On indique à Doctrine quelle entité ce repository gère.
        parent::__construct($registry, HistoriqueAdmin::class);
    }

    /**
     * Renvoie TOUT l'historique, du plus récent au plus ancien.
     * Utilisée par la page admin « Historique des modifications ».
     *
     * @return HistoriqueAdmin[]
     */

    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('h')            // 'h' = une ligne d'historique
            ->innerJoin('h.simulation', 's')->addSelect('s')       // la demande concernée (toujours présente)
            ->innerJoin('s.destinationRef', 'd')->addSelect('d')   // sa destination (toujours présente)
            ->leftJoin('s.user', 'u')->addSelect('u')              // son client (peut être NULL : compte supprimé)
            ->orderBy('h.dateModif', 'DESC')                       // le plus récent en premier
            ->addOrderBy('h.id', 'DESC')                           // à égalité de date, la dernière insérée d'abord
            ->getQuery()
            ->getResult();
    }
}