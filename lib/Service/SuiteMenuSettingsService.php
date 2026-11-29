<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Führende OrgSuite-Konfiguration für den Suite-Menü-Schalter.
 * Vertrag: AppConfig-Schlüssel 'menu_enabled' der App 'orgsuite', Werte '1'/'0', Default '1' (Menü an).
 */
final class SuiteMenuSettingsService {
    private const KEY = 'menu_enabled';
    private const DEFAULT = '1';

    public function __construct(private IAppConfig $config) {}

    public function menuEnabled(): bool {
        return $this->config->getValueString(Application::APP_ID, self::KEY, self::DEFAULT) !== '0';
    }

    public function saveMenuEnabled(string $value): string {
        if ($value !== '1' && $value !== '0') {
            throw new InvalidArgumentException('Nur 1 oder 0 sind als Wert zulässig.');
        }
        $this->config->setValueString(Application::APP_ID, self::KEY, $value);
        return $value;
    }
}
