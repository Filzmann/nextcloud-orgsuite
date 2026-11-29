<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Capability;

use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCP\Capabilities\ICapability;

/**
 * Veröffentlicht den instanzweiten Suite-Menü-Schalter als Capability.
 * Vertrag: ['orgsuite' => ['menu_enabled' => bool]] — Fachapps registrieren ihre eigene
 * Hauptnavigation, wenn menu_enabled === false.
 */
final class SuiteMenuCapability implements ICapability {
    public function __construct(
        private SuiteMenuSettingsService $menu,
    ) {
    }

    public function getCapabilities(): array {
        return [
            'orgsuite' => [
                'menu_enabled' => $this->menu->menuEnabled(),
            ],
        ];
    }
}
