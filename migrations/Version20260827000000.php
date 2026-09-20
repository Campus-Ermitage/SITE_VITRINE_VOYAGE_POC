<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Création du schéma initial (users, simulations) - équivalent de l'ancien install.sql.
 */
final class Version20260827000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial : users, simulations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'user',
                date_inscription DATETIME NOT NULL,
                UNIQUE INDEX uniq_email (email)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE simulations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                region VARCHAR(30) NOT NULL,
                destination VARCHAR(150) NOT NULL,
                date_depart DATE NOT NULL,
                date_retour DATE NOT NULL,
                budget INT NOT NULL,
                voyageurs INT NOT NULL,
                duree INT NOT NULL,
                type_sejour VARCHAR(50) NOT NULL,
                transport VARCHAR(50) NOT NULL,
                ville_depart VARCHAR(100) NOT NULL,
                ville_arrivee VARCHAR(100) NOT NULL,
                bebes INT NOT NULL,
                enfants INT NOT NULL,
                adultes INT NOT NULL,
                seniors INT NOT NULL,
                animaux VARCHAR(100) DEFAULT NULL,
                hebergement VARCHAR(50) NOT NULL,
                rythme VARCHAR(20) NOT NULL,
                interets VARCHAR(255) DEFAULT NULL,
                besoins_specifiques LONGTEXT DEFAULT NULL,
                attentes LONGTEXT DEFAULT NULL,
                telephone VARCHAR(30) NOT NULL,
                statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
                date_envoi DATETIME NOT NULL,
                INDEX idx_simulations_user (user_id),
                CONSTRAINT fk_simulations_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE simulations');
        $this->addSql('DROP TABLE users');
    }
}
