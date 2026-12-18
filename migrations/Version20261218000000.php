<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Crée la table historique_admin (changements de statut des simulations faits par un admin). */
final class Version20261218000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table historique_admin';
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('historique_admin')) {
            return;
        }

        $this->addSql("CREATE TABLE historique_admin (
            IdHistorique INT AUTO_INCREMENT NOT NULL,
            IdAdmin INT DEFAULT NULL,
            IdSimulation INT NOT NULL,
            Nom_Admin VARCHAR(100) NOT NULL,
            Ancien_Statut VARCHAR(20) NOT NULL,
            Nouveau_Statut VARCHAR(20) NOT NULL,
            Commentaire TEXT DEFAULT NULL,
            Date_Modif DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_HISTORIQUE_ADMIN (IdAdmin),
            INDEX IDX_HISTORIQUE_SIMULATION (IdSimulation),
            PRIMARY KEY (IdHistorique),
            CONSTRAINT fk_historique_admin FOREIGN KEY (IdAdmin) REFERENCES utilisateur (IdUser) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT fk_historique_simulation FOREIGN KEY (IdSimulation) REFERENCES simulation (IdSimulation) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS historique_admin');
    }
}
