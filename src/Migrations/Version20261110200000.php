<?php

declare(strict_types=1);

/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\SuluWalkerOSBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Legt die Tabelle für die Tagging-Einstellungen pro Webspace an.
 */
final class Version20261110200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC WalkerOS: create the webspace tagging settings table';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $this->skipIf($schema->hasTable('wsc_walkeros_webspace_settings'), 'The settings table already exists.');

        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_walkeros_webspace_settings (
              webspace_key VARCHAR(191) NOT NULL,
              enabled TINYINT DEFAULT NULL,
              events JSON NOT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              UNIQUE INDEX wsc_walkeros_webspace_settings_unique (webspace_key),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS wsc_walkeros_webspace_settings');
    }
}
