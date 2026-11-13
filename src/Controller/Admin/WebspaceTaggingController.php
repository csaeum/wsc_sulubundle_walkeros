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

namespace WSC\SuluWalkerOSBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Rest\Exception\MissingParameterException;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WSC\SuluWalkerOSBundle\Admin\WebspaceTaggingAdmin;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Entity\WebspaceTaggingSettings;
use WSC\SuluWalkerOSBundle\Service\Ga4MeasurementId;
use WSC\SuluWalkerOSBundle\Service\NumericTagId;
use WSC\SuluWalkerOSBundle\Service\WalkerUrl;

/**
 * REST-API des Webspace-Tabs „WalkerOS": Schalter eines Webspace laden und speichern.
 *
 * Jeder Schalter hat drei Zustände: "inherit" (Standard aus der Konfiguration), "on", "off".
 * Die Adresse von walker.js ist ein Text, leer erbt die Konfiguration.
 * Die Rechte werden pro Webspace geprüft (WebspaceTaggingAdmin::getWebspaceSecurityContext),
 * deshalb kein SecuredControllerInterface mit einem festen Kontext.
 */
final class WebspaceTaggingController extends AbstractRestController
{
    private const STATE_INHERIT = 'inherit';

    private const STATE_ON = 'on';

    private const STATE_OFF = 'off';

    public function __construct(
        ViewHandlerInterface $viewHandler,
        private readonly EntityManagerInterface $entityManager,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly WebspaceManagerInterface $webspaceManager,
    ) {
        parent::__construct($viewHandler);
    }

    public function getAction(Request $request): Response
    {
        $webspaceKey = $this->resolveWebspaceKey($request, PermissionTypes::VIEW);

        return $this->handleView($this->view($this->serialize($webspaceKey), 200));
    }

    public function putAction(Request $request): Response
    {
        $webspaceKey = $this->resolveWebspaceKey($request, PermissionTypes::EDIT);
        $payload = $request->getPayload()->all();

        $enabled = $this->decodeState($payload['enabled'] ?? self::STATE_INHERIT);
        $walkerUrl = $this->decodeWalkerUrl($payload['walkerUrl'] ?? null);
        $ga4MeasurementId = $this->decodeGa4MeasurementId($payload['ga4MeasurementId'] ?? null);
        $metaPixelId = $this->decodeNumericId($payload['metaPixelId'] ?? null, 'metaPixelId', 'Meta pixel ID');
        $pinterestTagId = $this->decodeNumericId($payload['pinterestTagId'] ?? null, 'pinterestTagId', 'Pinterest tag ID');
        $metaServer = $this->decodeState($payload['metaServer'] ?? self::STATE_INHERIT);
        $pinterestServer = $this->decodeState($payload['pinterestServer'] ?? self::STATE_INHERIT);
        $events = [];
        $submittedEvents = \is_array($payload['events'] ?? null) ? $payload['events'] : [];
        foreach (Configuration::EVENTS as $event) {
            $state = $this->decodeState($submittedEvents[$event] ?? self::STATE_INHERIT);
            if (null !== $state) {
                $events[$event] = $state;
            }
        }

        $settings = $this->entityManager->getRepository(WebspaceTaggingSettings::class)
            ->findOneBy(['webspaceKey' => $webspaceKey]);
        if (!$settings instanceof WebspaceTaggingSettings) {
            $settings = new WebspaceTaggingSettings($webspaceKey);
            $this->entityManager->persist($settings);
        }
        $settings->setEnabled($enabled)->setEvents($events)->setWalkerUrl($walkerUrl)->setGa4MeasurementId($ga4MeasurementId)
            ->setMetaPixelId($metaPixelId)->setPinterestTagId($pinterestTagId)
            ->setMetaServer($metaServer)->setPinterestServer($pinterestServer);

        $this->entityManager->flush();

        return $this->handleView($this->view($this->serialize($webspaceKey), 200));
    }

    private function resolveWebspaceKey(Request $request, string $permission): string
    {
        $webspaceKey = $request->query->getString('webspace');
        if ('' === $webspaceKey) {
            throw new MissingParameterException(self::class, 'webspace');
        }
        if (null === $this->webspaceManager->findWebspaceByKey($webspaceKey)) {
            throw new NotFoundHttpException(\sprintf('Webspace "%s" not found.', $webspaceKey));
        }

        $this->securityChecker->checkPermission(
            WebspaceTaggingAdmin::getWebspaceSecurityContext($webspaceKey),
            $permission,
        );

        return $webspaceKey;
    }

    private function decodeState(mixed $state): ?bool
    {
        return match ($state) {
            self::STATE_INHERIT => null,
            self::STATE_ON => true,
            self::STATE_OFF => false,
            default => throw new BadRequestHttpException('Invalid state, allowed: inherit, on, off.'),
        };
    }

    private function decodeWalkerUrl(mixed $url): ?string
    {
        if (null !== $url && !\is_string($url)) {
            throw new BadRequestHttpException('Invalid walkerUrl, expected a string.');
        }

        try {
            return WalkerUrl::normalize($url);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }

    private function decodeGa4MeasurementId(mixed $id): ?string
    {
        if (null !== $id && !\is_string($id)) {
            throw new BadRequestHttpException('Invalid ga4MeasurementId, expected a string.');
        }

        try {
            return Ga4MeasurementId::normalize($id);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }

    private function decodeNumericId(mixed $id, string $field, string $label): ?string
    {
        if (null !== $id && !\is_string($id)) {
            throw new BadRequestHttpException(\sprintf('Invalid %s, expected a string.', $field));
        }

        try {
            return NumericTagId::normalize($id, $label);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }

    private function encodeState(?bool $value): string
    {
        return match ($value) {
            null => self::STATE_INHERIT,
            true => self::STATE_ON,
            false => self::STATE_OFF,
        };
    }

    /**
     * @return array{id: string, groups: array<string, list<string>>, settings: array{enabled: string, events: array<string, string>, walkerUrl: string, ga4MeasurementId: string, metaPixelId: string, pinterestTagId: string, metaServer: string, pinterestServer: string}}
     */
    private function serialize(string $webspaceKey): array
    {
        $settings = $this->entityManager->getRepository(WebspaceTaggingSettings::class)
            ->findOneBy(['webspaceKey' => $webspaceKey]);

        $events = [];
        foreach (Configuration::EVENTS as $event) {
            $events[$event] = $this->encodeState($settings?->getEvents()[$event] ?? null);
        }

        return [
            'id' => $webspaceKey,
            'groups' => Configuration::EVENT_GROUPS,
            'settings' => [
                'enabled' => $this->encodeState($settings?->getEnabled()),
                'events' => $events,
                'walkerUrl' => $settings?->getWalkerUrl() ?? '',
                'ga4MeasurementId' => $settings?->getGa4MeasurementId() ?? '',
                'metaPixelId' => $settings?->getMetaPixelId() ?? '',
                'pinterestTagId' => $settings?->getPinterestTagId() ?? '',
                'metaServer' => $this->encodeState($settings?->getMetaServer()),
                'pinterestServer' => $this->encodeState($settings?->getPinterestServer()),
            ],
        ];
    }
}
