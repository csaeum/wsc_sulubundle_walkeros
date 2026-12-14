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

namespace WSC\SuluWalkerOSBundle\Service;

/**
 * Übergang von der Sulu-Website in den Shop (#24): prüft das Ziel gegen die Liste der Shop-Hosts
 * und baut den signierten Token, den der Shop an der Zieladresse findet.
 *
 * Token: base64url(JSON) "." base64url(HMAC-SHA256 über den ersten Teil). Der JSON enthält nur
 * Einwilligungsstand, Kennung und Ablaufzeit. Ohne Einwilligung steht keine Kennung darin.
 */
final class ShopHandover
{
    /** Name des Dienstes im Banner (siehe walkeros-consent.js) */
    private const SERVICE = 'walkeros';

    /** Cookie der Session-Quelle von walker.js (Docker-Stacks/analytics-walkeros #11) */
    private const DEVICE_COOKIE = 'elbDeviceId';

    /** Version des Token-Formats, siehe docs/architecture.md (Vertrag Sulu und Shop) */
    public const VERSION = 1;

    /**
     * @param list<string> $hosts Erlaubte Ziel-Hosts, kleingeschrieben
     */
    public function __construct(
        private readonly bool $enabled,
        private readonly string $path,
        private readonly array $hosts,
        private readonly string $secret,
        private readonly int $ttl,
        private readonly string $consentCookie,
        private readonly string $tokenParameter,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled && '' !== $this->secret && [] !== $this->hosts;
    }

    public function isAllowedTarget(string $target): bool
    {
        $parts = \parse_url($target);
        if (false === $parts || 'https' !== ($parts['scheme'] ?? null) || !isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return \in_array(\strtolower($parts['host']), $this->hosts, true);
    }

    /**
     * Pfad der Umleitungs-Route mit Ziel, für Links im Theme. Ein Ziel außerhalb der Liste
     * bleibt unverändert, ebenso alles bei abgeschaltetem Übergang.
     */
    public function linkTo(string $target): string
    {
        if (!$this->isEnabled() || !$this->isAllowedTarget($target)) {
            return $target;
        }

        return $this->path . '?ziel=' . \rawurlencode($target);
    }

    /**
     * Zieladresse mit dem Token als Query-Parameter. Ein vorhandener Parameter gleichen Namens
     * wird ersetzt, Fragment und übrige Query bleiben.
     *
     * @param array<string, string> $cookies
     */
    public function redirectUrl(string $target, array $cookies, int $now): string
    {
        $parts = \parse_url($target);
        if (false === $parts || !isset($parts['host'])) {
            throw new \InvalidArgumentException('Invalid target.');
        }

        \parse_str($parts['query'] ?? '', $query);
        $query[$this->tokenParameter] = $this->token($cookies, $now);

        return 'https://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '/') . '?' . \http_build_query($query, '', '&', \PHP_QUERY_RFC3986)
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }

    /**
     * @param array<string, string> $cookies
     */
    public function token(array $cookies, int $now): string
    {
        $consent = $this->consent($cookies[$this->consentCookie] ?? null);
        $payload = ['v' => self::VERSION, 'consent' => $consent, 'exp' => $now + $this->ttl];

        $device = $cookies[self::DEVICE_COOKIE] ?? '';
        if (($consent['analytics'] || $consent['marketing']) && 1 === \preg_match('/^[A-Za-z0-9_-]{8,64}$/', $device)) {
            $payload['ids'] = ['walkeros' => $device];
        }

        $body = $this->encode(\json_encode($payload, \JSON_THROW_ON_ERROR));

        return $body . '.' . $this->encode(\hash_hmac('sha256', $body, $this->secret, true));
    }

    /**
     * Liest die Kategorien aus dem Consent-Cookie von orestbida (nur lesen, keine Abhängigkeit
     * zum Consent-Bundle). Gilt wie im Browser (walkeros-consent.js): "analytics" zählt nur,
     * wenn der Dienst "walkeros" nicht abgewählt wurde. Die Liste der gewählten Dienste kennt
     * den Banner nicht vollständig, deshalb gilt eine nicht leere Liste ohne "walkeros" als
     * abgewählt (Datenschutz zuerst).
     *
     * @return array{analytics: bool, marketing: bool}
     */
    private function consent(?string $cookie): array
    {
        $none = ['analytics' => false, 'marketing' => false];
        if (null === $cookie || '' === $cookie) {
            return $none;
        }

        $data = \json_decode(\rawurldecode($cookie), true);
        if (!\is_array($data) || !isset($data['categories']) || !\is_array($data['categories'])) {
            return $none;
        }

        $services = \is_array($data['services'] ?? null) ? $data['services'] : [];
        $analyticsServices = $services['analytics'] ?? null;
        $serviceOk = !\is_array($analyticsServices) || [] === $analyticsServices || \in_array(self::SERVICE, $analyticsServices, true);

        return [
            'analytics' => \in_array('analytics', $data['categories'], true) && $serviceOk,
            'marketing' => \in_array('marketing', $data['categories'], true),
        ];
    }

    private function encode(string $data): string
    {
        return \rtrim(\strtr(\base64_encode($data), '+/', '-_'), '=');
    }
}
