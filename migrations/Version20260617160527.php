<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260617160527 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user CHANGE roles roles JSON NOT NULL');
        $this->addSql('ALTER TABLE website_tools ADD CONSTRAINT FK_BD906EBB18F45C82 FOREIGN KEY (website_id) REFERENCES website (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE website_tools ADD CONSTRAINT FK_BD906EBB752C489C FOREIGN KEY (tools_id) REFERENCES tools (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE website_tools DROP FOREIGN KEY FK_BD906EBB18F45C82');
        $this->addSql('ALTER TABLE website_tools DROP FOREIGN KEY FK_BD906EBB752C489C');
    }
}
