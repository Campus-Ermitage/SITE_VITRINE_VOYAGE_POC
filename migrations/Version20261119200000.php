<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Crée la table journal_admin (qui a validé / refusé / supprimé / changé un rôle). */
final class Version20261119200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table journal_admin';
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('journal_admin')) {
            return;
        }

        $this->addSql("CREATE TABLE journal_admin (
            IdJournal INT AUTO_INCREMENT NOT NULL,
            IdAdmin INT DEFAULT NULL,
            Admin_nom VARCHAR(200) NOT NULL,
            Action VARCHAR(30) NOT NULL,
            Cible VARCHAR(255) NOT NULL,
            Cible_type VARCHAR(20) NOT NULL,
            Cible_id INT DEFAULT NULL,
            Date_action DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_JOURNAL_ADMIN (IdAdmin),
            PRIMARY KEY (IdJournal),
            CONSTRAINT fk_journal_admin FOREIGN KEY (IdAdmin) REFERENCES utilisateur (IdUser) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS journal_admin');
    }
}
