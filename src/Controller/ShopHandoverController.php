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

namespace WSC\SuluWalkerOSBundle\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\SuluWalkerOSBundle\Service\ShopHandover;

/**
 * Umleitung in den Shop mit signiertem Token (#24). Die Antwort ist nie cachebar: Sulu liefert
 * Seiten aus dem HTTP-Cache, ein Token pro Besucher gehört deshalb nicht ins HTML.
 */
final class ShopHandoverController
{
    public function __construct(private readonly ShopHandover $handover)
    {
    }

    public function __invoke(Request $request): Response
    {
        if (!$this->handover->isEnabled()) {
            return $this->noStore(new Response('', Response::HTTP_NOT_FOUND));
        }

        $target = $request->query->get('ziel');
        if (!\is_string($target) || !$this->handover->isAllowedTarget($target)) {
            return $this->noStore(new Response('', Response::HTTP_BAD_REQUEST));
        }

        /** @var array<string, string> $cookies */
        $cookies = \array_filter($request->cookies->all(), '\is_string');

        return $this->noStore(new RedirectResponse(
            $this->handover->redirectUrl($target, $cookies, \time()),
            Response::HTTP_FOUND,
        ));
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
