<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Führende OrgSuite-Konfiguration für die sichtbaren Suite-Menübezeichnungen.
 * Vertrag: FLZ-Bezeichnung als AppConfig-Schlüssel 'flz_menu_label' (Default 'Filzmann'),
 * BR-/Gremien-Bezeichnung als 'br_menu_label' (Default 'BR'), Datenschutz-Bezeichnung
 * als 'ds_menu_label' (Default 'Datenschutz'); sie sind die Single-Source-of-Truth
 * für Navigation, Quermenü und App-Icon-Monogramm.
 */
final class SuiteLabelSettingsService {
    private const FLZ_KEY = 'flz_menu_label';
    private const BR_KEY = 'br_menu_label';
    private const DS_KEY = 'ds_menu_label';
    private const DEFAULT_FLZ_LABEL = 'Filzmann';
    private const DEFAULT_BR_LABEL = 'BR';
    private const DEFAULT_DS_LABEL = 'Datenschutz';
    private const MAX_LENGTH = 40;

    public function __construct(private IAppConfig $config) {}

    public function flzLabel(): string {
        return $this->label(self::FLZ_KEY, self::DEFAULT_FLZ_LABEL);
    }

    public function brLabel(): string {
        return $this->label(self::BR_KEY, self::DEFAULT_BR_LABEL);
    }

    public function dsLabel(): string {
        return $this->label(self::DS_KEY, self::DEFAULT_DS_LABEL);
    }

    public function flzNavigationLabel(): string {
        return $this->flzLabel() . '-Anwendungen';
    }

    public function brNavigationLabel(): string {
        return $this->brLabel() . '-Anwendungen';
    }

    public function dsNavigationLabel(): string {
        return $this->dsLabel() . '-Anwendungen';
    }

    /** True, wenn eine individuelle FLZ-Bezeichnung gespeichert ist (statt des Standardwerts). */
    public function hasCustomFlzLabel(): bool {
        return $this->hasCustomLabel(self::FLZ_KEY);
    }

    /** True, wenn eine individuelle BR-/Gremien-Bezeichnung gespeichert ist (statt des Standardwerts). */
    public function hasCustomBrLabel(): bool {
        return $this->hasCustomLabel(self::BR_KEY);
    }

    /** True, wenn eine individuelle Datenschutz-Bezeichnung gespeichert ist (statt des Standardwerts). */
    public function hasCustomDsLabel(): bool {
        return $this->hasCustomLabel(self::DS_KEY);
    }

    public function saveFlzLabel(string $label): string {
        return $this->saveLabel(self::FLZ_KEY, $label);
    }

    public function saveBrLabel(string $label): string {
        return $this->saveLabel(self::BR_KEY, $label);
    }

    public function saveDsLabel(string $label): string {
        return $this->saveLabel(self::DS_KEY, $label);
    }

    private function label(string $key, string $default): string {
        $stored = $this->config->getValueString(Application::APP_ID, $key, '');
        if ($stored === '') return $default;

        try {
            return $this->normalize($stored);
        } catch (InvalidArgumentException) {
            return $default;
        }
    }

    private function hasCustomLabel(string $key): bool {
        return trim($this->config->getValueString(Application::APP_ID, $key, '')) !== '';
    }

    private function saveLabel(string $key, string $label): string {
        $normalized = $this->normalize($label);
        $this->config->setValueString(Application::APP_ID, $key, $normalized);
        return $normalized;
    }

    private function normalize(string $label): string {
        if (preg_match('/[\x00-\x1F\x7F]/u', $label) === 1) {
            throw new InvalidArgumentException('Die Menübezeichnung muss aus höchstens 40 sichtbaren Zeichen bestehen.');
        }
        $label = preg_replace('/\s+/u', ' ', trim($label)) ?? '';
        $length = preg_match_all('/./us', $label);
        if ($label === '' || $length === false || $length > self::MAX_LENGTH) {
            throw new InvalidArgumentException('Die Menübezeichnung muss aus höchstens 40 sichtbaren Zeichen bestehen.');
        }
        return $label;
    }
}
