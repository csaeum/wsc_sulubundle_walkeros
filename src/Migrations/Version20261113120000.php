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
 * Ergänzt die GA4-Mess-ID je Webspace.
 */
final class Version20261113120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC WalkerOS: add the GA4 measurement ID to the webspace tagging settings';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $this->skipIf(
            $schema->getTable('wsc_walkeros_webspace_settings')->hasColumn('ga4_measurement_id'),
            'The ga4_measurement_id column already exists.',
        );

        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings ADD ga4_measurement_id VARCHAR(32) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings DROP COLUMN ga4_measurement_id');
    }
}
