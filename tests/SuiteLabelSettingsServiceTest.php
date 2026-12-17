<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $service = new SuiteLabelSettingsService($config);

    assertSameValue('Filzmann', $service->flzLabel(), 'Ohne Konfiguration muss der bisherige Menüname erhalten bleiben.');
    $config->values['orgsuite']['flz_menu_label'] = "Ungültig\nGespeichert";
    assertSameValue('Filzmann', $service->flzLabel(), 'Eine ungültige gespeicherte Bezeichnung muss sicher auf den Standard zurückfallen.');
    unset($config->values['orgsuite']['flz_menu_label']);
    assertSameValue('Meine Organisation', $service->saveFlzLabel('  Meine   Organisation  '), 'Die Menübezeichnung wird normalisiert.');
    assertSameValue('Meine Organisation', $service->flzLabel(), 'Die gespeicherte Menübezeichnung wird nicht gelesen.');
    assertSameValue('Meine Organisation-Anwendungen', $service->flzNavigationLabel(), 'Das Quermenü verwendet nicht dieselbe kanonische Bezeichnung.');
    assertSameValue('Datenschutz', $service->dsLabel(), 'Ohne Konfiguration muss der DS-Standard bleiben.');
    assertSameValue('Datenschutz X', $service->saveDsLabel(' Datenschutz  X '), 'Die DS-Menübezeichnung wird normalisiert.');
    assertSameValue('Datenschutz X-Anwendungen', $service->dsNavigationLabel(), 'Das DS-Quermenü verwendet nicht dieselbe kanonische Bezeichnung.');
    assertSameValue(true, $service->hasCustomDsLabel(), 'Eine gespeicherte DS-Bezeichnung muss als individuelle Marke erkannt werden.');
    assertSameValue('Meine Organisation', $service->saveFlzLabel('Meine Organisation'), 'Wiederholtes Speichern muss idempotent bleiben.');

    $persisted = $config->values['orgsuite']['flz_menu_label'] ?? null;
    foreach (['', "Ungültig\nName", str_repeat('x', 41)] as $invalid) {
        try {
            $service->saveFlzLabel($invalid);
            throw new RuntimeException('Eine ungültige Suite-Menübezeichnung wurde akzeptiert.');
        } catch (InvalidArgumentException) {
        }
        assertSameValue($persisted, $config->values['orgsuite']['flz_menu_label'] ?? null, 'Eine ungültige Bezeichnung hat den gespeicherten Stand verändert.');
    }

    // BR-Seite: eigene konfigurierbare Gremien-Bezeichnung (Default BR), damit die Suite auf andere Gremien öffnen kann.
    assertSameValue('BR', $service->brLabel(), 'Ohne Konfiguration muss der bisherige BR-Menüname erhalten bleiben.');
    assertSameValue('BR-Anwendungen', $service->brNavigationLabel(), 'Das BR-Quermenü verwendet die bisherige Bezeichnung.');
    assertSameValue(false, $service->hasCustomBrLabel(), 'Ohne gespeicherte BR-Bezeichnung darf keine individuelle Marke angenommen werden.');
    assertSameValue('Personalrat', $service->saveBrLabel('  Personalrat  '), 'Die BR-Menübezeichnung wird normalisiert.');
    assertSameValue('Personalrat', $service->brLabel(), 'Die gespeicherte BR-Menübezeichnung wird nicht gelesen.');
    assertSameValue('Personalrat-Anwendungen', $service->brNavigationLabel(), 'Das BR-Quermenü folgt der konfigurierten Bezeichnung.');
    assertSameValue(true, $service->hasCustomBrLabel(), 'Eine gespeicherte BR-Bezeichnung muss als individuelle Marke erkannt werden.');
    assertSameValue('Meine Organisation', $service->flzLabel(), 'Das Speichern der BR-Bezeichnung verändert die FLZ-Bezeichnung nicht.');

    $persistedBr = $config->values['orgsuite']['br_menu_label'] ?? null;
    foreach (['', "Ungültig\nName", str_repeat('x', 41)] as $invalid) {
        try {
            $service->saveBrLabel($invalid);
            throw new RuntimeException('Eine ungültige BR-Menübezeichnung wurde akzeptiert.');
        } catch (InvalidArgumentException) {
        }
        assertSameValue($persistedBr, $config->values['orgsuite']['br_menu_label'] ?? null, 'Eine ungültige BR-Bezeichnung hat den gespeicherten Stand verändert.');
    }
    $config->values['orgsuite']['br_menu_label'] = "Ungültig\nGespeichert";
    assertSameValue('BR', $service->brLabel(), 'Eine ungültige gespeicherte BR-Bezeichnung muss sicher auf den Standard zurückfallen.');

    echo "OrgSuite suite label settings service tests passed\n";
}
