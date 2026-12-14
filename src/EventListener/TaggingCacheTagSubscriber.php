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

use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\SuluWalkerOSBundle\Cache\TaggingCache;

/**
 * Versieht jede Website-Antwort mit dem Cache-Tag des Bundles.
 *
 * Auch Seiten ohne Attribute brauchen das Tag: Wird das Tagging eingeschaltet, müssen sie
 * aus dem Cache fallen, obwohl sie bisher kein data-elb enthielten.
 *
 * Das Tag muss vor dem TagListener von FOSHttpCache (Priorität 0) gesetzt werden, der den
 * Tag-Header schreibt; danach hinzugefügte Tags landen nie im Cache. Gleiche Priorität wie
 * Sulus eigene Tagger (z. B. WebspaceTagSubscriber).
 */
final class TaggingCacheTagSubscriber implements EventSubscriberInterface
{
    public const PRIORITY = 2048;

    /**
     * @param SymfonyResponseTagger|null $responseTagger null ohne FOSHttpCacheBundle (z. B. Dev-Umgebung)
     */
    public function __construct(
        private readonly ?SymfonyResponseTagger $responseTagger,
        private readonly RequestAnalyzerInterface $requestAnalyzer,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['addTag', self::PRIORITY]];
    }

    public function addTag(ResponseEvent $event): void
    {
        if (null === $this->responseTagger || !$event->isMainRequest()) {
            return;
        }

        if (null === $this->requestAnalyzer->getWebspace()) {
            return;
        }

        $this->responseTagger->addTags([TaggingCache::TAG]);
    }
}
