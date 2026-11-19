<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajoute utilisateur.Admin_principal et désigne comme administrateur principal
 * le plus ancien compte admin (plus petit IdUser parmi les admins).
 */
final class Version20261119300000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de utilisateur.Admin_principal (administrateur principal)';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('utilisateur')->hasColumn('Admin_principal')) {
            return;
        }

        $this->addSql('ALTER TABLE utilisateur ADD Admin_principal TINYINT(1) NOT NULL DEFAULT 0');
        $this->addSql("UPDATE utilisateur SET Admin_principal = 1
            WHERE IdUser = (SELECT id FROM (SELECT MIN(IdUser) AS id FROM utilisateur WHERE Role = 'admin') AS premier)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP Admin_principal');
    }
}
