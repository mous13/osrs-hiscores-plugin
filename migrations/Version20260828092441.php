<?php

declare(strict_types=1);

namespace CitadelOsrsHiscoresPluginMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260828092441 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'add account verification columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE osrs_account ADD verified TINYINT NOT NULL, ADD challenge_skill VARCHAR(32) DEFAULT NULL, ADD challenge_xp INT UNSIGNED DEFAULT NULL, ADD challenge_expires_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE osrs_account DROP verified, DROP challenge_skill, DROP challenge_xp, DROP challenge_expires_at');
    }
}
