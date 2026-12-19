<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Zweck: Hält den app-eigenen Demo-Content-Status von orgsuite (AppConfig-Schlüssel
 * 'demo_content_active'). OrgSuite ist reine Suite-Infrastruktur ohne fachliche
 * Demo-Daten (DC-01) und besitzt daher kein Demo-Pack; dieser Status bildet die
 * zentrale DemoContentStateChangedEvent-Steuerung (z. B. über die Gruppe
 * 'Datenschutzbeauftragte') 1:1 auf die eigene App ab. Es werden ausschließlich
 * orgsuite-eigene AppConfig-Werte gelesen und geschrieben, niemals fremde App-Daten.
 */
final class DemoContentStateService {
    public const ACTIVE_KEY = 'demo_content_active';

    public function __construct(private IAppConfig $config) {}

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
