<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Plateforme de location : réservations, favoris et avis.
 */
final class Version20261126120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tables app_reservation, app_favori et app_avis pour la location de logements';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE app_avis (id INT AUTO_INCREMENT NOT NULL, logement_id INT NOT NULL, user_id INT DEFAULT NULL, auteur_nom VARCHAR(150) NOT NULL, note SMALLINT NOT NULL, commentaire LONGTEXT NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX idx_avis_logement (logement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE app_favori (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, logement_id INT NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', UNIQUE INDEX uniq_favori_user_logement (user_id, logement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE app_reservation (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, logement_id INT NOT NULL, logement_titre VARCHAR(255) NOT NULL, ville VARCHAR(255) NOT NULL, user_id INT NOT NULL, voyageur_nom VARCHAR(150) NOT NULL, voyageur_email VARCHAR(180) NOT NULL, telephone VARCHAR(30) DEFAULT NULL, date_arrivee DATE NOT NULL COMMENT '(DC2Type:date_immutable)', date_depart DATE NOT NULL COMMENT '(DC2Type:date_immutable)', voyageurs SMALLINT NOT NULL, nuits SMALLINT NOT NULL, prix_nuit NUMERIC(10, 2) NOT NULL, frais_menage NUMERIC(10, 2) NOT NULL, frais_service NUMERIC(10, 2) NOT NULL, total NUMERIC(10, 2) NOT NULL, statut VARCHAR(20) NOT NULL, message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', UNIQUE INDEX UNIQ_1B2D6FE9AEA34913 (reference), INDEX idx_reservation_logement (logement_id), INDEX idx_reservation_user (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_avis');
        $this->addSql('DROP TABLE app_favori');
        $this->addSql('DROP TABLE app_reservation');
    }
}
