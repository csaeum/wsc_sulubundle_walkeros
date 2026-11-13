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
 * Ergänzt die Schalter für den Serverweg (Conversions API) von Meta und Pinterest je Webspace.
 */
final class Version20261113140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC WalkerOS: add the server-side switches for Meta and Pinterest to the webspace tagging settings';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $table = $schema->getTable('wsc_walkeros_webspace_settings');
        $this->skipIf(
            $table->hasColumn('meta_server') && $table->hasColumn('pinterest_server'),
            'The columns meta_server and pinterest_server already exist.',
        );

        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings ADD meta_server TINYINT(1) DEFAULT NULL, ADD pinterest_server TINYINT(1) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings DROP COLUMN meta_server, DROP COLUMN pinterest_server');
    }
}
