<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
}
namespace OCP\Capabilities { interface ICapability { public function getCapabilities(): array; } }
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\Capability\SuiteMenuCapability;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };

    $targets = new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N());
    $expectedMenuApps = [
        'flz' => ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        'br' => ['brtop', 'brstunden', 'brsprechstundenbuch'],
        'ds' => ['flz_permission_matrix', 'flz_data_protection'],
    ];

    $capability = new SuiteMenuCapability(new SuiteMenuSettingsService($config), $targets);
    assertSameValue(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'Ohne gespeicherten Wert muss die Capability menu_enabled=true und die Menü-App-IDs je Suite melden (Default).');

    $config->setValueString('orgsuite', 'menu_enabled', '1');
    assertSameValue(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'menu_enabled=1 muss true plus menu_apps melden.');

    $config->setValueString('orgsuite', 'menu_enabled', '0');
    assertSameValue(['orgsuite' => ['menu_enabled' => false, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'menu_enabled=0 muss false melden; menu_apps bleibt als Kataloginformation erhalten.');

    $config->setValueString('orgsuite', 'menu_enabled', 'kaputt');
    assertSameValue(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'Ein ungültiger gespeicherter Wert muss defensiv als Default (true) gelesen werden.');

    echo "OrgSuite suite menu capability tests passed\n";
}
