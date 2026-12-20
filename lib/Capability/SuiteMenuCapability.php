<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Capability;

use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCA\OrgSuite\PublicApi\V1\Contract;
use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
use OCP\Capabilities\ICapability;

/**
 * Veröffentlicht den instanzweiten Suite-Menü-Schalter als Capability.
 * Vertrag: ['orgsuite' => ['contract_version' => string, 'menu_enabled' => bool, 'menu_apps' => array{flz:list<string>,br:list<string>,ds:list<string>}]] —
 * contract_version ist der additive Versionshandshake (Contract::VERSION); Consumer prüfen
 * Contract::supports(<version>) und behandeln eine nicht unterstützte Version fail-closed.
 * Fachapps registrieren ihre eigene Hauptnavigation, wenn menu_enabled === false ODER die eigene
 * App-ID nicht in menu_apps ihrer Suite steht (Fallback, damit Menüziele nicht still verschwinden).
 * menu_apps listet die Katalog-Menüziele; die pro-Nutzer-Sichtbarkeit filtert jede App selbst.
 */
final class SuiteMenuCapability implements ICapability
{
    private bool $collecting = false;

    public function __construct(
        private SuiteMenuSettingsService $menu,
        private SuiteCatalogProvider $targets,
    )
    {
    }

    public function getCapabilities(): array
    {
        // Beim Lesen der ProductFamily-Deklarationen ruft Nextcloud auch
        // diesen Provider erneut auf. Nur der äußere Aufruf liefert das Menü.
        if ($this->collecting)
        {
            return [];
        }

        $this->collecting = true;
        try
        {
            return [
                'orgsuite' => [
                    'contract_version' => Contract::VERSION,
                    'menu_enabled' => $this->menu->menuEnabled(),
                    'menu_apps' => $this->targets->menuAppIdsBySuite(),
                ],
            ];
        }
        finally
        {
            $this->collecting = false;
        }
    }
}
