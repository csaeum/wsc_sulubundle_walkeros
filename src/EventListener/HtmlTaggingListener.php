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

use Dom\HTMLDocument;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\ElementTagger;
use WSC\SuluWalkerOSBundle\Tagging\LinkTagger;

/**
 * Zeichnet im fertigen HTML der Website Links (Downloads, externe, E-Mail, Telefon) und weitere
 * Elemente (Akkordeons, Suche, Regeln aus der Konfiguration) aus, auch in Inhalten aus dem
 * Text-Editor. Die Templates des Projekts bleiben unverändert.
 *
 * Läuft nur für HTML-Antworten der Website (Hauptanfrage, Status 200, mit Webspace) und nur,
 * wenn mindestens eines der zuständigen Events eingeschaltet ist. Sonst bleibt die Antwort
 * unberührt. Die Seite wird einmal geparst. Weil der Listener in der Anwendung läuft, liegt das
 * ausgezeichnete HTML im Sulu-HTTP-Cache. Ein Fehler beim Auszeichnen lässt die Seite nie
 * scheitern: die Antwort bleibt dann unverändert.
 *
 * @phpstan-import-type Rule from ElementTagger
 */
final class HtmlTaggingListener implements EventSubscriberInterface
{
    private const LINK_EVENTS = ['file_download', 'link_outbound', 'contact_click'];

    /**
     * @param list<string> $internalHosts
     * @param list<Rule> $rules
     */
    public function __construct(
        private readonly WebspaceTagging $tagging,
        private readonly LinkTagger $linkTagger,
        private readonly ElementTagger $elementTagger,
        private readonly LoggerInterface $logger,
        private readonly array $internalHosts,
        private readonly array $rules = [],
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['tagHtml', -64]];
    }

    public function tagHtml(ResponseEvent $event): void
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

        $enabled = [];
        foreach ([...self::LINK_EVENTS, ...$this->elementTagger->events($this->rules)] as $name) {
            $enabled[$name] = $this->tagging->isEnabled($name);
        }
        if (!\in_array(true, $enabled, true)) {
            return;
        }

        $content = $response->getContent();
        if (false === $content || '' === $content) {
            return;
        }

        try {
            $document = HTMLDocument::createFromString($content, \LIBXML_NOERROR);
            $links = $this->linkTagger->apply($document, $event->getRequest()->getHost(), $this->internalHosts, [
                'file_download' => $enabled['file_download'],
                'link_outbound' => $enabled['link_outbound'],
                'contact_click' => $enabled['contact_click'],
            ]);
            $elements = $this->elementTagger->apply($document, $enabled, $this->rules, 1 === \preg_match('/<body[\s>]/i', $content));
            $tagged = $links || $elements ? $document->saveHtml() : $content;
        } catch (\Throwable $exception) {
            $this->logger->warning('walkerOS tagging skipped: ' . $exception->getMessage());

            return;
        }

        if ($tagged !== $content) {
            $response->setContent($tagged);
        }
    }
}
