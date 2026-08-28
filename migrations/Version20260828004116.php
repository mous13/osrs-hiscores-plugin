<?php

declare(strict_types=1);

namespace CitadelOsrsHiscoresPluginMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260828004116 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'add osrs account table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE osrs_account (username VARCHAR(12) NOT NULL, normalized_username VARCHAR(12) NOT NULL, game_mode VARCHAR(32) NOT NULL, main TINYINT NOT NULL, hiscores JSON DEFAULT NULL, fetched_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_111DC3E167204872 (normalized_username), INDEX IDX_111DC3E18B8E8428 (created_at), INDEX IDX_111DC3E143625D9F (updated_at), INDEX IDX_111DC3E1A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE osrs_account ADD CONSTRAINT FK_111DC3E1A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE osrs_account DROP FOREIGN KEY FK_111DC3E1A76ED395');
        $this->addSql('DROP TABLE osrs_account');
    }
}
