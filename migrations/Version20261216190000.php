<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'contact_message.site: which site\'s form a message came through (gregsuehr.com, gregishere.com)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message ADD site VARCHAR(64) DEFAULT NULL');
        $this->addSql("UPDATE contact_message SET site = 'gregsuehr.com' WHERE site IS NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message DROP site');
    }
}
