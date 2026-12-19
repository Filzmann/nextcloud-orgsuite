<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
}

namespace OCP\App {
    interface IAppManager {
        public function isEnabledForUser($appId, $user = null);
        public function isInstalled($appId);
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Service\SuiteAvailabilityService;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $apps = new class implements IAppManager {
        public array $installed = ['flzurlaub'];
        public function isEnabledForUser($appId, $user = null): bool { return false; }
        public function isInstalled($appId): bool { return in_array($appId, $this->installed, true); }
    };
    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $availability = new SuiteAvailabilityService($apps, $catalog);

    // Nur wenn mindestens eine Katalog-App der Suite installiert ist, sind deren Einstellungen sichtbar.
    $state = $availability->availability();
    assertSameValue(true, $state['flz'], 'FLZ ist verfügbar, sobald eine FLZ-Katalog-App installiert ist.');
    assertSameValue(false, $state['br'], 'BR ist nicht verfügbar, solange keine BR-Katalog-App installiert ist.');
    assertSameValue(false, $state['ds'], 'DS ist nicht verfügbar, solange keine DS-Katalog-App installiert ist.');
    assertSameValue(true, $availability->isSuiteAvailable('flz'), 'isSuiteAvailable folgt der Installationsprüfung.');
    assertSameValue(false, $availability->isSuiteAvailable('br'), 'isSuiteAvailable ist false ohne installierte Katalog-App.');
    assertSameValue(false, $availability->isSuiteAvailable('unbekannt'), 'Unbekannte Suites sind nie verfügbar.');

    $apps->installed = ['brtop', 'brstunden'];
    $state = $availability->availability();
    assertSameValue(false, $state['flz'], 'FLZ ist nicht verfügbar ohne installierte FLZ-Katalog-App.');
    assertSameValue(true, $state['br'], 'BR ist verfügbar, sobald eine BR-Katalog-App installiert ist.');

    $apps->installed = [];
    assertSameValue(['flz' => false, 'br' => false, 'ds' => false], $availability->availability(), 'Ohne installierte Katalog-Apps ist keine Suite verfügbar.');

    echo "OrgSuite availability service tests passed\n";
}
