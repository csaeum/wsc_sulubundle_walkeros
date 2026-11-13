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
 * Ergänzt die Adresse von walker.js je Webspace (#23).
 */
final class Version20261113070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC WalkerOS: add the walker.js URL to the webspace tagging settings';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $this->skipIf(
            $schema->getTable('wsc_walkeros_webspace_settings')->hasColumn('walker_url'),
            'The walker_url column already exists.',
        );

        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings ADD walker_url VARCHAR(2048) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings DROP COLUMN walker_url');
    }
}
