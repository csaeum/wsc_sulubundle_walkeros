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
 * Ergänzt die Pixel-ID von Meta und die Tag-ID von Pinterest je Webspace.
 */
final class Version20261113130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC WalkerOS: add the Meta pixel ID and the Pinterest tag ID to the webspace tagging settings';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $table = $schema->getTable('wsc_walkeros_webspace_settings');
        $this->skipIf(
            $table->hasColumn('meta_pixel_id') && $table->hasColumn('pinterest_tag_id'),
            'The columns meta_pixel_id and pinterest_tag_id already exist.',
        );

        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings ADD meta_pixel_id VARCHAR(32) DEFAULT NULL, ADD pinterest_tag_id VARCHAR(32) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wsc_walkeros_webspace_settings DROP COLUMN meta_pixel_id, DROP COLUMN pinterest_tag_id');
    }
}
