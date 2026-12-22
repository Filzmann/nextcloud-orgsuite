<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { class Event {} interface IEventListener { public function handle(Event $event): void; } }
namespace OCP\Navigation\Events { class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {} }
namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; public function imagePath(string $appName, string $file): string; }
    interface INavigationManager { public const TYPE_APPS = 'link'; public function add(callable $entry): void; }
}
namespace OCP\App { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\Tests\Support\NavigationFixture;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Listener\NavigationListener;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use OCP\EventDispatcher\Event;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\IAppConfig;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    $user = new class implements IUser
    {
        public function getUID(): string
        {
            return 'ordinary';
        }
    };
    $session = new class($user) implements IUserSession { public function __construct(private ?IUser $user) {} public function getUser(): ?IUser { return $this->user; } };
    $apps = new class implements IAppManager {
        public array $enabled = ['flzurlaub', 'brstunden'];
        public function isEnabledForUser($appId, $user = null): bool { return in_array($appId, $this->enabled, true); }
    };
    $navigation = new class implements INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry; }
    };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName . (isset($arguments['suite']) ? '/' . $arguments['suite'] : ''); }
        public function imagePath(string $appName, string $file): string { return '/image/' . $appName . '/' . $file; }
    };
    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $config = new class implements IAppConfig {
        public array $values = ['orgsuite' => ['flz_menu_label' => 'FLZ Demo']];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $labels = new SuiteLabelSettingsService($config);
    $menu = new SuiteMenuSettingsService($config);
    $listener = new NavigationListener($session, $navigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N());
    $listener->handle(new Event());
    if ($navigation->entries !== []) throw new RuntimeException('Fremdes Event erzeugt Navigation.');
    $listener->handle(new LoadAdditionalEntriesEvent());
    $entries = array_map(static fn(callable $entry): array => $entry(), $navigation->entries);
    if (array_column($entries, 'id') !== ['orgsuite-flz', 'orgsuite-br'] || $entries[0]['name'] !== 'FLZ Demo' || $entries[1]['name'] !== 'BR' || $entries[0]['href'] !== '/route/orgsuite.entry.flz' || $entries[0]['icon'] !== '/route/orgsuite.icon.show/flz' || $entries[1]['icon'] !== '/route/orgsuite.icon.show/br') {
        throw new RuntimeException('Suite-Navigation wird nicht korrekt registriert.');
    }
    $labels->saveBrLabel('Personalrat');
    $gremiumNavigation = new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    (new NavigationListener($session, $gremiumNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    $gremiumEntries = array_map(static fn(callable $entry): array => $entry(), $gremiumNavigation->entries);
    if (($gremiumEntries[1]['name'] ?? null) !== 'Personalrat') {
        throw new RuntimeException('Die BR-Navigation muss der konfigurierten Gremien-Bezeichnung folgen.');
    }
    $apps->enabled = [];
    $emptyNavigation = new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    (new NavigationListener($session, $emptyNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if ($emptyNavigation->entries !== []) throw new RuntimeException('Leere Suite wird angezeigt.');

    $apps->enabled = ['flz_akut'];
    $acuteNavigation = new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    (new NavigationListener($session, $acuteNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    $acuteEntries = array_map(static fn(callable $entry): array => $entry(), $acuteNavigation->entries);
    if (array_column($acuteEntries, 'id') !== ['orgsuite-flz']) {
        throw new RuntimeException('Die Akutschichtvermittlung aktiviert den FLZ-Einstieg nicht.');
    }

    $apps->enabled = ['flz_akut', 'flz_permission_matrix'];
    $dsNavigation = new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    (new NavigationListener($session, $dsNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    $dsEntries = array_map(static fn(callable $entry): array => $entry(), $dsNavigation->entries);
    if (array_column($dsEntries, 'id') !== ['orgsuite-flz', 'orgsuite-ds']
        || $dsEntries[1]['name'] !== 'Datenschutz' || $dsEntries[1]['order'] !== 82
        || $dsEntries[1]['href'] !== '/route/orgsuite.entry.ds' || $dsEntries[1]['icon'] !== '/route/orgsuite.icon.show/ds') {
        throw new RuntimeException('Der Datenschutz-Suite-Einstieg (ds) wird nicht korrekt registriert.');
    }

    $loggedOut = new class implements IUserSession { public function getUser(): ?IUser { return null; } };
    (new NavigationListener($loggedOut, $emptyNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if ($emptyNavigation->entries !== []) throw new RuntimeException('Anonyme Navigation wurde registriert.');

    $missingCatalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader([]), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $apps->enabled = ['flzplaner'];
    (new NavigationListener($session, $emptyNavigation, $url, NavigationFixture::visibility($missingCatalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if ($emptyNavigation->entries !== []) throw new RuntimeException('Fehlender Katalog erzeugt einen unsicheren FLZ-Einstieg.');

    echo "OrgSuite navigation listener execution tests passed\n";
}
