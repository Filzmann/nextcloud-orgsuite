<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
}
namespace OCP\Capabilities { interface ICapability { public function getCapabilities(): array; } }
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\PublicApi\V1\Contract;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Capability\SuiteMenuCapability;
    use OCA\OrgSuite\Service\ProductFamilyReader;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\assertThrows;
    use function OCA\OrgSuite\Tests\Support\productFamilyCapabilities;

    $config = new class implements IAppConfig
    {
        public array $values = [];
        public bool $failRead = false;

        public function getValueString(string $appId, string $key, string $default = ''): string
        {
            if ($this->failRead)
            {
                throw new RuntimeException('AppConfig nicht verfügbar');
            }
            return $this->values[$appId][$key] ?? $default;
        }

        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };

    $targets = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $expectedMenuApps = [
        'flz' => ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        'br' => ['brtop', 'brstunden', 'brsprechstundenbuch'],
        'ds' => ['flz_permission_matrix', 'flz_data_protection'],
    ];

    $capability = new SuiteMenuCapability(new SuiteMenuSettingsService($config), $targets);
    assertSameValue(['orgsuite' => ['contract_version' => '1.0', 'menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'Ohne gespeicherten Wert muss die Capability menu_enabled=true und die Menü-App-IDs je Suite melden (Default).');

    $config->setValueString('orgsuite', 'menu_enabled', '1');
    assertSameValue(['orgsuite' => ['contract_version' => '1.0', 'menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'menu_enabled=1 muss true plus menu_apps melden.');

    $config->setValueString('orgsuite', 'menu_enabled', '0');
    assertSameValue(['orgsuite' => ['contract_version' => '1.0', 'menu_enabled' => false, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'menu_enabled=0 muss false melden; menu_apps bleibt als Kataloginformation erhalten.');

    $config->setValueString('orgsuite', 'menu_enabled', 'kaputt');
    assertSameValue(['orgsuite' => ['contract_version' => '1.0', 'menu_enabled' => true, 'menu_apps' => $expectedMenuApps]], $capability->getCapabilities(), 'Ein ungültiger gespeicherter Wert muss defensiv als Default (true) gelesen werden.');

    // Wie Nextcloud ruft der Manager bei jeder Aggregation auch OrgSuite auf.
    $manager = new class extends \OC\CapabilitiesManager
    {
        public SuiteMenuCapability $provider;
        public int $calls = 0;

        public function getCapabilities(bool $public = false, bool $initialState = false): array
        {
            if (++$this->calls > 2)
            {
                throw new LogicException('Abbruch vor unbeschränkter Rekursion');
            }
            return array_replace_recursive(
                $public ? [] : productFamilyCapabilities(),
                $public ? [] : $this->provider->getCapabilities(),
            );
        }
    };
    $manager->provider = new SuiteMenuCapability(
        new SuiteMenuSettingsService($config),
        new SuiteCatalogProvider(new SuiteTargetCatalog(new ProductFamilyReader($manager), new \OCA\OrgSuite\Tests\Support\FakeL10N())),
    );
    $config->failRead = true;
    assertThrows(
        fn() => $manager->provider->getCapabilities(),
        RuntimeException::class,
        'Ein Fehler beim Lesen des Menüschalters muss erkennbar bleiben.',
    );
    $config->failRead = false;
    $config->setValueString('orgsuite', 'menu_enabled', '0');
    $result = $manager->getCapabilities(false, true);
    assertSameValue(2, $manager->calls, 'Alle Suiten müssen mit einer einzigen inneren Capability-Abfrage auskommen.');
    assertSameValue(
        [
            'contract_version' => '1.0',
            'menu_enabled' => false,
            'menu_apps' => $expectedMenuApps,
        ],
        $result['orgsuite'] ?? null,
        'Nach einem Fehler muss die nächste Aggregation wieder alle Menüziele und den aktuellen Schalter liefern.',
    );

    // Versionshandshake (FR-02): die Capability deklariert die Vertragsversion des SuiteMenu-V1-Vertrags.
    assertSameValue('orgsuite', Contract::APP_ID, 'Contract::APP_ID muss orgsuite sein.');
    assertSameValue('1.0', Contract::VERSION, 'Contract::VERSION muss 1.0 sein.');
    assertSameValue(true, Contract::supports('1.0'), 'Contract::supports muss 1.0 bestätigen.');
    assertSameValue(false, Contract::supports('2.0'), 'Contract::supports darf 2.0 nicht bestätigen.');
    assertSameValue(false, Contract::supports(''), 'Contract::supports darf leere Version nicht bestätigen.');
    $payload = $capability->getCapabilities();
    assertSameValue(Contract::VERSION, $payload['orgsuite']['contract_version'] ?? null, 'SuiteMenuCapability muss contract_version = Contract::VERSION führen (Handshake).');
    assertSameValue(['contract_version', 'menu_enabled', 'menu_apps'], array_keys($payload['orgsuite']), 'SuiteMenu-Payload bleibt exakt [contract_version, menu_enabled, menu_apps].');

    echo "OrgSuite suite menu capability tests passed\n";
}
