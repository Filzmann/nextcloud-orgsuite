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
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Listener\NavigationListener;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use OCP\IAppConfig;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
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
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName; }
        public function imagePath(string $appName, string $file): string { return '/image/' . $appName . '/' . $file; }
    };
    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $config = new class implements IAppConfig {
        public array $values = ['orgsuite' => []];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $labels = new SuiteLabelSettingsService($config);
    $menu = new SuiteMenuSettingsService($config);

    $buildNavigation = static fn(): INavigationManager => new class implements INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry; }
    };

    // Default (kein gespeicherter Wert): Menüs werden registriert.
    $defaultNavigation = $buildNavigation();
    (new NavigationListener($session, $defaultNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if (array_column(array_map(static fn(callable $entry): array => $entry(), $defaultNavigation->entries), 'id') !== ['orgsuite-flz', 'orgsuite-br']) {
        throw new RuntimeException('Default menu_enabled=1 muss die Suite-Navigation registrieren.');
    }

    // menu_enabled=1: Menüs werden registriert.
    $config->setValueString('orgsuite', 'menu_enabled', '1');
    $enabledNavigation = $buildNavigation();
    (new NavigationListener($session, $enabledNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if (array_column(array_map(static fn(callable $entry): array => $entry(), $enabledNavigation->entries), 'id') !== ['orgsuite-flz', 'orgsuite-br']) {
        throw new RuntimeException('menu_enabled=1 muss die Suite-Navigation registrieren.');
    }

    // menu_enabled=0: Keine Navigationseinträge.
    $config->setValueString('orgsuite', 'menu_enabled', '0');
    $disabledNavigation = $buildNavigation();
    (new NavigationListener($session, $disabledNavigation, $url, NavigationFixture::visibility($catalog, $apps), $labels, $menu, NavigationFixture::ordinary(), new \OCA\OrgSuite\Tests\Support\FakeL10N()))->handle(new LoadAdditionalEntriesEvent());
    if ($disabledNavigation->entries !== []) {
        throw new RuntimeException('menu_enabled=0 darf keine Suite-Navigation registrieren.');
    }

    echo "OrgSuite suite menu navigation execution tests passed\n";
}
