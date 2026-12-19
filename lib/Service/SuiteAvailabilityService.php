<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
use OCP\App\IAppManager;

/**
 * Zweck: Ermittelt pro Suite, ob mindestens eine Katalog-App installiert ist.
 * Vertrag: Die Suite-Einstellungen (Bezeichnung, Icon) sind nur dann sichtbar
 * und schreibbar, wenn ihre Suite verfügbar ist; ohne installierte Katalog-App
 * bleibt die Suite in der Administration ausgeblendet.
 */
final class SuiteAvailabilityService {
    public const SUITES = [
        'flz',
        'br',
        'ds',
    ];

    public function __construct(
        private IAppManager $appManager,
        private SuiteCatalogProvider $targets,
    ) {
    }

    /** @return array{flz: bool, br: bool, ds: bool} */
    public function availability(): array {
        $result = [];
        foreach (self::SUITES as $suite) {
            $result[$suite] = $this->isSuiteAvailable($suite);
        }
        return $result;
    }

    public function isSuiteAvailable(string $suite): bool {
        if (!in_array($suite, self::SUITES, true)) {
            return false;
        }
        foreach ($this->targets->forSuite($suite) as $target) {
            if ($this->appManager->isInstalled($target['app'])) {
                return true;
            }
        }
        return false;
    }
}
