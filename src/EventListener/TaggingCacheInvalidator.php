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

namespace WSC\SuluWalkerOSBundle\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Sulu\Bundle\HttpCacheBundle\Cache\CacheManagerInterface;
use WSC\SuluWalkerOSBundle\Cache\TaggingCache;
use WSC\SuluWalkerOSBundle\Entity\WebspaceTaggingSettings;

/**
 * Entwertet alle gecachten Website-Seiten, sobald sich die Tagging-Einstellungen ändern.
 * Gesammelt wird pro Änderung, entwertet wird einmal nach dem Flush.
 */
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
final class TaggingCacheInvalidator
{
    private bool $dirty = false;

    /**
     * @param CacheManagerInterface|null $cacheManager null ohne aktiven Sulu-HttpCache (z. B. Dev-Umgebung)
     */
    public function __construct(private readonly ?CacheManagerInterface $cacheManager)
    {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->dirty || null === $this->cacheManager) {
            return;
        }

        $this->dirty = false;

        try {
            $this->cacheManager->invalidateTag(TaggingCache::TAG);
        } catch (\Throwable) {
            // The settings are saved already; a failing proxy must not break saving.
            // Cached pages expire on their own after their lifetime.
        }
    }

    private function collect(object $entity): void
    {
        if ($entity instanceof WebspaceTaggingSettings) {
            $this->dirty = true;
        }
    }
}
