<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201100311 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, nombre_places INT NOT NULL, prix_total NUMERIC(10, 2) NOT NULL, statut VARCHAR(30) NOT NULL, date_reservation DATETIME NOT NULL, passager_id INT NOT NULL, etape_depart_id INT NOT NULL, etape_arrivee_id INT NOT NULL, INDEX IDX_42C8495571A51189 (passager_id), INDEX IDX_42C8495583114BA4 (etape_depart_id), INDEX IDX_42C84955DA68921E (etape_arrivee_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495571A51189 FOREIGN KEY (passager_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495583114BA4 FOREIGN KEY (etape_depart_id) REFERENCES etape_trajet (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955DA68921E FOREIGN KEY (etape_arrivee_id) REFERENCES etape_trajet (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495571A51189');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495583114BA4');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955DA68921E');
        $this->addSql('DROP TABLE reservation');
    }
}
