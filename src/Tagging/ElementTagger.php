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

namespace WSC\SuluWalkerOSBundle\Tagging;

use Dom\Element;
use Dom\HTMLDocument;

/**
 * Zeichnet Elemente im fertigen HTML anhand von CSS-Regeln aus, ohne dass ein Template
 * geändert werden muss.
 *
 * Eingebaut sind Akkordeons (<details><summary>) und Suchfelder mit Suchbegriff. Alle weiteren
 * Regeln kommen aus der Konfiguration (siehe Configuration, Key "rules"). Eine Regel gehört zu
 * einem Event und damit zu dessen Schalter. Elemente, die schon ein data-elb*-Attribut tragen,
 * bleiben unberührt. Treffen mehrere Regeln dasselbe Element, werden die Aktionen
 * zusammengelegt, sofern die Entität gleich ist.
 *
 * Werte in "data": ein fester Text, "@text" (Text des Elements), "@text:<css>" (Text eines
 * Nachfahren) oder "@attr:<name>". Leere Werte entfallen, Texte sind auf 100 Zeichen gekürzt.
 *
 * @phpstan-type Rule array{event: string, selector: string, entity: string, action: string, data: array<string, string>}
 */
final class ElementTagger
{
    private const MAX_TEXT_LENGTH = 100;

    private const BUILT_IN_ACCORDION = [
        'event' => 'accordion_toggle',
        'selector' => 'details > summary',
        'entity' => 'accordion',
        'action' => 'click:toggle',
        'data' => ['name' => '@text'],
    ];

    /**
     * Seitenweite Stufen als eigene, versteckte Marker am Ende des <body>, je Stufe ein Element
     * (Ergebnis z. B. "page scroll_50", ohne data-elb ist die Entität "page").
     *
     * Nicht mehrere Stufen an einem Element: walker.js löst bei jedem wait- bzw. scroll-Zeitpunkt
     * alle Aktionen dieses Trigger-Typs am Element aus (#32). Die Scroll-Marker positioniert
     * walkeros-consent.js bei 25/50/75/100 % der Seitenhöhe (Attribut data-wsc-scroll). Ihr
     * Trigger ist scroll(100): Er feuert beim Scrollen, sobald der 1-px-Marker im Viewport ist.
     * "impression" geht nicht, weil walker.js dafür sichtbare, unverdeckte Elemente verlangt.
     */
    public const MARKER_ATTRIBUTE = 'data-wsc-elb-marker';
    private const SCROLL_ATTRIBUTE = 'data-wsc-scroll';
    private const PAGE_MARKERS = [
        'page_scroll' => [25 => 'scroll(100):scroll_25', 50 => 'scroll(100):scroll_50', 75 => 'scroll(100):scroll_75', 100 => 'scroll(100):scroll_100'],
        'engagement' => [15 => 'wait(15000):engaged_15', 30 => 'wait(30000):engaged_30', 60 => 'wait(60000):engaged_60'],
    ];

    /**
     * Trigger mit Parameter, von denen walker.js je Element nur einen sinnvoll auswertet (#32).
     */
    private const SINGLE_STAGE_TRIGGERS = ['scroll', 'wait', 'pulse'];

    /**
     * Opt-in: markiert das <body>, damit walkeros-userdata.js aktiv wird (Enhanced Conversions).
     * Das Attribut enthält keine Daten, nur den Schalter.
     */
    private const USER_DATA_EVENT = 'user_data';
    private const USER_DATA_ATTRIBUTE = 'data-wsc-userdata';

    public function __construct(private readonly AttributeBuilder $attributes)
    {
    }

    /**
     * Die Events, für die dieser Tagger zuständig sein kann (eingebaute und aus Regeln).
     *
     * @param list<Rule> $rules
     *
     * @return list<string>
     */
    public function events(array $rules): array
    {
        return \array_values(\array_unique([
            'search',
            ...\array_keys(self::PAGE_MARKERS),
            'video',
            self::USER_DATA_EVENT,
            self::BUILT_IN_ACCORDION['event'],
            ...\array_map(static fn (array $rule): string => $rule['event'], $rules),
        ]));
    }

    /**
     * @param array<string, bool> $enabled Event => an
     * @param list<Rule> $rules
     * @param bool $pageMarkers false für Fragmente ohne eigenes <body> (z. B. Debug-Toolbar, ESI),
     *                          dort entstünden die Seiten-Marker sonst doppelt
     *
     * @return bool ob etwas geändert wurde
     */
    public function apply(HTMLDocument $document, array $enabled, array $rules, bool $pageMarkers = true): bool
    {
        /** @var \SplObjectStorage<Element, array{entity: string, data: array<string, string>, actions: list<string>}> $pending */
        $pending = new \SplObjectStorage();

        foreach ([self::BUILT_IN_ACCORDION, ...$rules] as $rule) {
            if ($enabled[$rule['event']] ?? false) {
                $this->collectRule($document, $rule, $pending);
            }
        }
        if ($enabled['search'] ?? false) {
            $this->collectSearch($document, $pending);
        }

        foreach ($pending as $element) {
            /** @var array{entity: string, data: array<string, string>, actions: list<string>} $info */
            $info = $pending[$element];
            foreach ($this->attributes->entityAttributes($info['entity'], $info['data']) as $name => $value) {
                $element->setAttribute($name, $value);
            }
            $element->setAttribute('data-elbaction', $this->attributes->actionValue(\implode(';', $info['actions'])));
        }

        $markers = $pageMarkers && $this->appendPageMarkers($document, $enabled);
        $video = ($enabled['video'] ?? false) && $this->tagVideos($document);

        $userData = ($enabled[self::USER_DATA_EVENT] ?? false) && $this->tagUserData($document);

        return \count($pending) > 0 || $markers || $video || $userData;
    }

    /**
     * Setzt am <body> den Schalter für walkeros-userdata.js. Ohne <body> oder mit vorhandenem
     * Attribut des Themes bleibt alles unverändert.
     */
    private function tagUserData(HTMLDocument $document): bool
    {
        $body = $document->body;
        if (null === $body || $body->hasAttribute(self::USER_DATA_ATTRIBUTE)) {
            return false;
        }

        $body->setAttribute(self::USER_DATA_ATTRIBUTE, '');

        return true;
    }

    /**
     * Markiert eingebettete Videos (YouTube, Vimeo, eigene Datei) mit der Entität "video" und
     * Anbieter und Kennung. Ohne Aktion: die Events (start, progress, complete) erzeugt das
     * mitgelieferte Skript walkeros-video.js, weil kein Trigger von walker.js den Player kennt.
     * YouTube-Adressen bekommen enablejsapi=1, sonst meldet der Player nichts zurück.
     */
    private function tagVideos(HTMLDocument $document): bool
    {
        $changed = false;

        foreach ($document->querySelectorAll('[data-consent-src-value], iframe[src], video') as $element) {
            $source = $element->getAttribute('data-consent-src-value') ?? $element->getAttribute('src') ?? '';
            $info = 'video' === \strtolower($element->localName) ? $this->fileVideo($element) : $this->embeddedVideo($source);
            if (null === $info) {
                continue;
            }

            foreach (['data-consent-src-value', 'src'] as $attribute) {
                $value = $element->getAttribute($attribute);
                if (null !== $value && 'youtube' === $info['provider'] && !\str_contains($value, 'enablejsapi=')) {
                    $element->setAttribute($attribute, $value . (\str_contains($value, '?') ? '&' : '?') . 'enablejsapi=1');
                    $changed = true;
                }
            }

            if ($this->hasWalkerAttribute($element) || null !== $element->closest('[data-elb="video"]')) {
                continue;
            }

            foreach ($this->attributes->entityAttributes('video', $info) as $name => $value) {
                $element->setAttribute($name, $value);
            }
            $changed = true;
        }

        return $changed;
    }

    /**
     * @return array{provider: string, id: string}|null
     */
    private function embeddedVideo(string $url): ?array
    {
        if (1 === \preg_match('#^(?:https:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]+)(?:\?(.*))?$#', $url, $match)) {
            if ('videoseries' === $match[1]) {
                \parse_str($match[2] ?? '', $query);

                return isset($query['list']) && \is_string($query['list']) ? ['provider' => 'youtube', 'id' => $query['list']] : null;
            }

            return ['provider' => 'youtube', 'id' => $match[1]];
        }

        if (1 === \preg_match('#^(?:https:)?//player\.vimeo\.com/video/(\d+)#', $url, $match)) {
            return ['provider' => 'vimeo', 'id' => $match[1]];
        }

        return null;
    }

    /**
     * @return array{provider: string, id: string}
     */
    private function fileVideo(Element $video): array
    {
        $source = $video->getAttribute('src') ?? $video->querySelector('source[src]')?->getAttribute('src') ?? '';
        $name = \pathinfo((string) \parse_url($source, \PHP_URL_PATH), \PATHINFO_FILENAME);

        return ['provider' => 'file', 'id' => $this->normalizeText(\rawurldecode($name))];
    }

    /**
     * Hängt je Stufe einen versteckten Marker an das Ende des <body>. Das <body> selbst bleibt
     * unverändert. Ist ein Marker schon da (Listener zweimal gelaufen), kommt er nicht doppelt.
     *
     * @param array<string, bool> $enabled
     */
    private function appendPageMarkers(HTMLDocument $document, array $enabled): bool
    {
        $body = $document->body;
        if (null === $body) {
            return false;
        }

        $changed = false;
        foreach (self::PAGE_MARKERS as $event => $stages) {
            if (!($enabled[$event] ?? false)) {
                continue;
            }
            foreach ($stages as $stage => $action) {
                $name = $event . '_' . $stage;
                if (null !== $body->querySelector(\sprintf('[%s="%s"]', self::MARKER_ATTRIBUTE, $name))) {
                    continue;
                }

                $marker = $document->createElement('div');
                $marker->setAttribute('hidden', '');
                $marker->setAttribute(self::MARKER_ATTRIBUTE, $name);
                if ('page_scroll' === $event) {
                    $marker->setAttribute(self::SCROLL_ATTRIBUTE, (string) $stage);
                }
                $marker->setAttribute('data-elbaction', $this->attributes->actionValue($action));
                $body->appendChild($marker);
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * @param Rule $rule
     * @param \SplObjectStorage<Element, array{entity: string, data: array<string, string>, actions: list<string>}> $pending
     */
    private function collectRule(HTMLDocument $document, array $rule, \SplObjectStorage $pending): void
    {
        foreach ($document->querySelectorAll($rule['selector']) as $element) {
            if ($this->hasWalkerAttribute($element)) {
                continue;
            }

            $data = [];
            foreach ($rule['data'] as $key => $source) {
                $value = $this->resolve($element, $source);
                if ('' !== $value) {
                    $data[$key] = $value;
                }
            }

            $this->register($pending, $element, $rule['entity'], $data, $rule['action']);
        }
    }

    /**
     * Ein Suchfeld mit ausgefülltem Wert (Ergebnisseite): die Auszeichnung sitzt am Formular.
     *
     * @param \SplObjectStorage<Element, array{entity: string, data: array<string, string>, actions: list<string>}> $pending
     */
    private function collectSearch(HTMLDocument $document, \SplObjectStorage $pending): void
    {
        foreach ($document->querySelectorAll('input[type="search"]') as $input) {
            $term = $this->normalizeText($input->getAttribute('value') ?? '');
            $form = $input->closest('form');
            if ('' === $term || null === $form || $this->hasWalkerAttribute($form) || $pending->contains($form)) {
                continue;
            }

            $this->register($pending, $form, 'search', ['term' => $term], 'load:view');
        }
    }

    /**
     * @param \SplObjectStorage<Element, array{entity: string, data: array<string, string>, actions: list<string>}> $pending
     * @param array<string, string> $data
     */
    private function register(\SplObjectStorage $pending, Element $element, string $entity, array $data, string $action): void
    {
        if (!$pending->contains($element)) {
            $pending[$element] = ['entity' => $entity, 'data' => $data, 'actions' => [$action]];

            return;
        }

        /** @var array{entity: string, data: array<string, string>, actions: list<string>} $info */
        $info = $pending[$element];
        if ($info['entity'] !== $entity || \in_array($action, $info['actions'], true)) {
            return;
        }

        // walker.js would fire every stage of this trigger type at once (#32), the first rule wins
        $trigger = $this->triggerType($action);
        if (\in_array($trigger, self::SINGLE_STAGE_TRIGGERS, true)) {
            foreach ($info['actions'] as $existing) {
                if ($this->triggerType($existing) === $trigger) {
                    return;
                }
            }
        }

        $info['actions'][] = $action;
        $info['data'] += $data;
        $pending[$element] = $info;
    }

    private function resolve(Element $element, string $source): string
    {
        if ('@text' === $source) {
            return $this->normalizeText($element->textContent);
        }
        if (\str_starts_with($source, '@text:')) {
            $node = $element->querySelector(\substr($source, 6));

            return $this->normalizeText(null === $node ? '' : $node->textContent);
        }
        if (\str_starts_with($source, '@attr:')) {
            return $this->normalizeText($element->getAttribute(\substr($source, 6)) ?? '');
        }

        return $source;
    }

    private function normalizeText(?string $text): string
    {
        $text = \trim((string) \preg_replace('/\s+/u', ' ', $text ?? ''));

        return \mb_strlen($text) > self::MAX_TEXT_LENGTH ? \mb_substr($text, 0, self::MAX_TEXT_LENGTH) : $text;
    }

    /**
     * "wait(15000):engaged_15" → "wait".
     */
    private function triggerType(string $action): string
    {
        return \strtolower((string) \strtok(\explode(':', $action, 2)[0], '('));
    }

    private function hasWalkerAttribute(Element $element): bool
    {
        foreach ($element->attributes as $attribute) {
            if (\str_starts_with($attribute->name, 'data-elb')) {
                return true;
            }
        }

        return false;
    }
}
