<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Ajoute le prénom des utilisateurs (utilisateur.Prenom). */
final class Version20261119100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la colonne utilisateur.Prenom';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('utilisateur')->hasColumn('Prenom')) {
            $this->addSql("ALTER TABLE utilisateur ADD Prenom VARCHAR(100) NOT NULL DEFAULT '' AFTER Password");
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP Prenom');
    }
}
