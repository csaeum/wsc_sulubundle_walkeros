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

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\LinkTagger;

/**
 * Zeichnet Downloads, externe Links sowie E-Mail- und Telefonlinks im fertigen HTML aus,
 * auch in Inhalten aus dem Text-Editor.
 *
 * Läuft nur für HTML-Antworten der Website (Hauptanfrage, Status 200, mit Webspace) und nur,
 * wenn mindestens eines der drei Events eingeschaltet ist. Sonst bleibt die Antwort unberührt.
 * Weil der Listener in der Anwendung läuft, liegt das ausgezeichnete HTML im Sulu-HTTP-Cache.
 * Ein Fehler beim Auszeichnen lässt die Seite nie scheitern: die Antwort bleibt dann unverändert.
 */
final class LinkTaggingListener implements EventSubscriberInterface
{
    /**
     * @param list<string> $internalHosts
     */
    public function __construct(
        private readonly WebspaceTagging $tagging,
        private readonly LinkTagger $linkTagger,
        private readonly LoggerInterface $logger,
        private readonly array $internalHosts,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['tagLinks', -64]];
    }

    public function tagLinks(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (
            !$event->isMainRequest()
            || 200 !== $response->getStatusCode()
            || $response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || !\str_contains(\strtolower((string) $response->headers->get('Content-Type')), 'text/html')
        ) {
            return;
        }

        $enabled = [
            'file_download' => $this->tagging->isEnabled('file_download'),
            'link_outbound' => $this->tagging->isEnabled('link_outbound'),
            'contact_click' => $this->tagging->isEnabled('contact_click'),
        ];
        if (!\in_array(true, $enabled, true)) {
            return;
        }

        $content = $response->getContent();
        if (false === $content || '' === $content) {
            return;
        }

        try {
            $tagged = $this->linkTagger->tag($content, $event->getRequest()->getHost(), $this->internalHosts, $enabled);
        } catch (\Throwable $exception) {
            $this->logger->warning('walkerOS link tagging skipped: ' . $exception->getMessage());

            return;
        }

        if ($tagged !== $content) {
            $response->setContent($tagged);
        }
    }
}
