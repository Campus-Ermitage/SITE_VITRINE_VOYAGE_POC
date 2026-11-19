<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Schéma de la base site_vitrine (11 tables) + suppression différée des comptes.
 * - Base vide : crée toutes les tables.
 * - Base existante (importée depuis site_vitrine.sql) : ajoute utilisateur.Date_suppression
 *   et supprime la table user_suppression (remplacée par cette colonne).
 */
final class Version20261119000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma site_vitrine + suppression différée des comptes (Date_suppression), retrait de user_suppression';
    }

    public function up(Schema $schema): void
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';

        if (!$schema->hasTable('utilisateur')) {
            // Base vide : création complète du schéma
            $this->addSql("CREATE TABLE destination (IdDestination INT AUTO_INCREMENT NOT NULL, Ville VARCHAR(100) NOT NULL, Region VARCHAR(100) DEFAULT NULL, PRIMARY KEY (IdDestination)) $opt");
            $this->addSql("CREATE TABLE theme (IdTheme INT AUTO_INCREMENT NOT NULL, Theme VARCHAR(100) NOT NULL, PRIMARY KEY (IdTheme)) $opt");
            $this->addSql("CREATE TABLE logement (IdLogement INT AUTO_INCREMENT NOT NULL, Type_Logement VARCHAR(100) NOT NULL, PRIMARY KEY (IdLogement)) $opt");
            $this->addSql("CREATE TABLE transport (IdTransport INT AUTO_INCREMENT NOT NULL, Type_Transport VARCHAR(100) NOT NULL, PRIMARY KEY (IdTransport)) $opt");
            $this->addSql("CREATE TABLE type_sejour (IdTypeSejour INT AUTO_INCREMENT NOT NULL, Type_Sejour VARCHAR(100) NOT NULL, PRIMARY KEY (IdTypeSejour)) $opt");
            $this->addSql("CREATE TABLE type_activite (IdType INT AUTO_INCREMENT NOT NULL, Type VARCHAR(100) NOT NULL, PRIMARY KEY (IdType)) $opt");
            $this->addSql("CREATE TABLE voyageur (IdVoyageur INT AUTO_INCREMENT NOT NULL, Type_Voyageur VARCHAR(100) NOT NULL, PRIMARY KEY (IdVoyageur)) $opt");
            $this->addSql("CREATE TABLE utilisateur (
                IdUser INT AUTO_INCREMENT NOT NULL,
                Login VARCHAR(50) NOT NULL,
                Password VARCHAR(255) NOT NULL,
                Contact VARCHAR(150) DEFAULT NULL,
                Nom VARCHAR(100) NOT NULL,
                Role ENUM('admin','user') NOT NULL DEFAULT 'user',
                Date_inscription DATE NOT NULL,
                Telephone VARCHAR(20) DEFAULT NULL,
                Date_suppression DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
                UNIQUE KEY login_unique (Login),
                PRIMARY KEY (IdUser)
            ) $opt");
            $this->addSql("CREATE TABLE simulation (
                IdSimulation INT AUTO_INCREMENT NOT NULL,
                Date_soumission DATE NOT NULL,
                Budget DECIMAL(10,2) DEFAULT NULL,
                Date_Depart DATE DEFAULT NULL,
                Date_Retour DATE DEFAULT NULL,
                Ville_Depart VARCHAR(100) DEFAULT NULL,
                Ville_Retour VARCHAR(100) DEFAULT NULL,
                IdUser INT DEFAULT NULL,
                IdDestination INT NOT NULL,
                IdTheme INT NOT NULL,
                IdLogement INT NOT NULL,
                IdTransport INT NOT NULL,
                IdTypeSejour INT NOT NULL,
                Besoin_Specifique TEXT DEFAULT NULL,
                Attentes TEXT DEFAULT NULL,
                Animaux VARCHAR(100) DEFAULT NULL,
                Statut ENUM('en_attente','validé','refusé') NOT NULL DEFAULT 'en_attente',
                Date_Envoie DATE DEFAULT NULL,
                PRIMARY KEY (IdSimulation),
                CONSTRAINT fk_simulation_user FOREIGN KEY (IdUser) REFERENCES utilisateur (IdUser) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT fk_simulation_destination FOREIGN KEY (IdDestination) REFERENCES destination (IdDestination) ON UPDATE CASCADE,
                CONSTRAINT fk_simulation_theme FOREIGN KEY (IdTheme) REFERENCES theme (IdTheme) ON UPDATE CASCADE,
                CONSTRAINT fk_simulation_logement FOREIGN KEY (IdLogement) REFERENCES logement (IdLogement) ON UPDATE CASCADE,
                CONSTRAINT fk_simulation_transport FOREIGN KEY (IdTransport) REFERENCES transport (IdTransport) ON UPDATE CASCADE,
                CONSTRAINT fk_simulation_typesejour FOREIGN KEY (IdTypeSejour) REFERENCES type_sejour (IdTypeSejour) ON UPDATE CASCADE
            ) $opt");
            $this->addSql("CREATE TABLE inclu_type (
                IdSimulation INT NOT NULL,
                IdType INT NOT NULL,
                PRIMARY KEY (IdSimulation, IdType),
                CONSTRAINT fk_inclutype_simulation FOREIGN KEY (IdSimulation) REFERENCES simulation (IdSimulation) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_inclutype_type FOREIGN KEY (IdType) REFERENCES type_activite (IdType) ON DELETE CASCADE ON UPDATE CASCADE
            ) $opt");
            $this->addSql("CREATE TABLE inclu_voyageur (
                IdSimulation INT NOT NULL,
                IdVoyageur INT NOT NULL,
                nbre_voyageur INT NOT NULL DEFAULT 1,
                PRIMARY KEY (IdSimulation, IdVoyageur),
                CONSTRAINT fk_incluvoyageur_simulation FOREIGN KEY (IdSimulation) REFERENCES simulation (IdSimulation) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_incluvoyageur_voyageur FOREIGN KEY (IdVoyageur) REFERENCES voyageur (IdVoyageur) ON DELETE CASCADE ON UPDATE CASCADE
            ) $opt");
        } elseif (!$schema->getTable('utilisateur')->hasColumn('Date_suppression')) {
            // Base existante (issue de site_vitrine.sql) : ajout de la colonne
            $this->addSql("ALTER TABLE utilisateur ADD Date_suppression DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'");
        }

        // Le journal des suppressions est remplacé par la colonne Date_suppression
        if ($schema->hasTable('user_suppression')) {
            $this->addSql('DROP TABLE user_suppression');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP Date_suppression');
        $this->addSql("CREATE TABLE user_suppression (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, deleted_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }
}
