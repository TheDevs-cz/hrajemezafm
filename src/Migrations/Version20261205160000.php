<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Payment note of the edition and the per-player mark that the bank account was e-mailed. Existing players get NULL:
 * the account was not known yet, so nobody has received it.
 */
final class Version20261205160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add edition.payment_note and player.payment_instructions_sent_at.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition ADD payment_note VARCHAR(200) DEFAULT NULL');
        $this->addSql('ALTER TABLE player ADD payment_instructions_sent_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE player DROP payment_instructions_sent_at');
        $this->addSql('ALTER TABLE edition DROP payment_note');
    }
}
