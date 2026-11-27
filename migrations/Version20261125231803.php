<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261125231803 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE reclamation (id INT AUTO_INCREMENT NOT NULL, description LONGTEXT NOT NULL, statut VARCHAR(30) NOT NULL, date_creation DATETIME NOT NULL, reservation_id INT NOT NULL, auteur_id INT NOT NULL, INDEX IDX_CE606404B83297E7 (reservation_id), INDEX IDX_CE60640460BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reclamation ADD CONSTRAINT FK_CE606404B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reclamation ADD CONSTRAINT FK_CE60640460BB6FE6 FOREIGN KEY (auteur_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reclamation DROP FOREIGN KEY FK_CE606404B83297E7');
        $this->addSql('ALTER TABLE reclamation DROP FOREIGN KEY FK_CE60640460BB6FE6');
        $this->addSql('DROP TABLE reclamation');
    }
}
