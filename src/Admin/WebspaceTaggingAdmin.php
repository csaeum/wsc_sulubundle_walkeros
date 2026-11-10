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

namespace WSC\SuluWalkerOSBundle\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Page\Infrastructure\Sulu\Admin\PageAdmin;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Registriert den Tab „WalkerOS" in den Webspace-Einstellungen des Sulu-Admins.
 *
 * Der Tab rendert die eigene View WebspaceTaggingForm (Resources/js). Die Rechte werden pro
 * Webspace vergeben, wie bei Sulus Analytics-Tab. Den Endpunkt liest das Admin-JS aus der
 * Admin-Konfiguration (getConfig).
 */
final class WebspaceTaggingAdmin extends Admin
{
    public const FORM_VIEW = 'wsc_sulu_walkeros.webspace_tagging';

    public const CONFIG_KEY = 'wsc_sulu_walkeros';

    private const ENDPOINT_ROUTE = 'wsc_sulu_walkeros.get_webspace_tagging';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly WebspaceManagerInterface $webspaceManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getWebspaceSecurityContext(string $webspaceKey): string
    {
        return \sprintf('wsc.walkeros.webspaces.%s', $webspaceKey);
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        if (!$this->hasSomeWebspacePermission()) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(self::FORM_VIEW, '/walkeros', self::FORM_VIEW)
                ->setOption('tabTitle', 'wsc.walkeros')
                ->setOption('tabOrder', 4097)
                ->setParent(PageAdmin::WEBSPACE_TABS_VIEW)
                ->addRerenderAttribute('webspace'),
        );
    }

    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    public function getConfig(): array
    {
        try {
            $endpoint = $this->urlGenerator->generate(self::ENDPOINT_ROUTE);
        } catch (RoutingException) {
            // Route not imported in the project yet, the view shows a hint instead of breaking the admin
            $endpoint = null;
        }

        return ['endpoints' => ['webspaceTagging' => $endpoint]];
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    public function getSecurityContexts(): array
    {
        $contexts = [];
        foreach ($this->webspaceManager->getWebspaceCollection()->getWebspaces() as $webspace) {
            $contexts[self::getWebspaceSecurityContext($webspace->getKey())] = self::getPermissions();
        }

        return [self::SULU_ADMIN_SECURITY_SYSTEM => ['Webspaces' => $contexts]];
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    public function getSecurityContextsWithPlaceholder(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Webspaces' => [self::getWebspaceSecurityContext('#webspace#') => self::getPermissions()],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private static function getPermissions(): array
    {
        return [PermissionTypes::VIEW, PermissionTypes::EDIT];
    }

    private function hasSomeWebspacePermission(): bool
    {
        foreach ($this->webspaceManager->getWebspaceCollection()->getWebspaces() as $webspace) {
            if ($this->securityChecker->hasPermission(self::getWebspaceSecurityContext($webspace->getKey()), PermissionTypes::VIEW)) {
                return true;
            }
        }

        return false;
    }
}
