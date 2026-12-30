<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { class Event {} interface IEventListener { public function handle(Event $event): void; } }
namespace OCP\AppFramework\Http\Events { class BeforeTemplateRenderedEvent extends \OCP\EventDispatcher\Event {} }
namespace OCP\AppFramework\Services { interface IInitialState { public function provideInitialState(string $key, $data): void; } }
namespace OCP\App { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; }
    final class Util {
        public static array $scripts = [];
        public static array $styles = [];
        public static function addScript(string $appId, string $script): void { self::$scripts[] = [$appId, $script]; }
        public static function addStyle(string $appId, string $style): void { self::$styles[] = [$appId, $style]; }
    }
}
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\Tests\Support\NavigationFixture;
    use OCA\OrgSuite\Service\SuiteNavigation;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Listener\SuiteAssetsListener;
    use OCA\OrgSuite\Service\ExternalLinkSettingsService;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\IAppConfig;
    use OCP\App\IAppManager;
    use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
    use OCP\EventDispatcher\Event;
    use OCP\AppFramework\Services\IInitialState;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Util;

    $user = new class implements IUser
    {
        public function getUID(): string
        {
            return 'ordinary';
        }
    };
    $session = new class($user) implements IUserSession { public function __construct(private ?IUser $user) {} public function getUser(): ?IUser { return $this->user; } };
    $apps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return in_array($appId, ['flzplaner', 'flzrecruitment', 'brtop'], true); }
    };
    $url = new class implements IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName; } };
    $initialState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $links = new ExternalLinkSettingsService($config);
    $targets = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $labels = new SuiteLabelSettingsService($config);
    $labels->saveFlzLabel('FLZ Demo');
    $order = $targets->keysBySuite();
    array_unshift($order['flz'], 'external:flz-docs');
    $order['flz'][] = 'external:inactive';
    array_unshift($order['br'], 'external:br-portal');
    $links->saveConfiguration([
        ['id' => 'flz-docs', 'suite' => 'flz', 'label' => 'FLZ-Dokumentation', 'url' => 'https://docs.example.test/flz', 'active' => true, 'openMode' => 'same'],
        ['id' => 'br-portal', 'suite' => 'br', 'label' => 'BR-Portal', 'url' => 'https://portal.example.test/br', 'active' => true, 'openMode' => 'new'],
        ['id' => 'inactive', 'suite' => 'flz', 'label' => 'Inaktiv', 'url' => 'https://inactive.example.test', 'active' => false, 'openMode' => 'new'],
    ], $order, $targets->keysBySuite());

    $menu = new SuiteMenuSettingsService($config);
    $listener = new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $initialState, $menu);
    $listener->handle(new Event());
    if (Util::$scripts !== [] || Util::$styles !== [] || $initialState->states !== []) throw new RuntimeException('Fremdes Event lädt Suite-Assets.');
    $listener->handle(new BeforeTemplateRenderedEvent());
    if (Util::$scripts !== [['orgsuite', 'suite-navigation']] || Util::$styles !== [['orgsuite', 'suite-navigation']]) {
        throw new RuntimeException('Suite-Assets werden nicht zentral registriert.');
    }
    $navigation = $initialState->states['suite-navigation'] ?? [];
    if (($navigation['flz']['label'] ?? null) !== 'FLZ Demo-Anwendungen') {
        throw new RuntimeException('Die konfigurierte FLZ-Menübezeichnung fehlt.');
    }
    if (($navigation['br']['label'] ?? null) !== 'BR-Anwendungen') {
        throw new RuntimeException('Die BR-Standard-Menübezeichnung fehlt.');
    }
    if (array_column($navigation['flz']['items'] ?? [], 'app') !== ['orgsuite-external-flz-docs', 'flzplaner', 'flzrecruitment']) {
        throw new RuntimeException('FLZ-Menüdaten sind nicht katalogisiert oder nicht auf aktivierte Apps begrenzt.');
    }
    if (($navigation['flz']['items'][2]['href'] ?? null) !== '/route/flzrecruitment.page.index') {
        throw new RuntimeException('Recruitment-Menüroute stammt nicht aus dem Katalog.');
    }
    if (($navigation['flz']['items'][0]['href'] ?? null) !== 'https://docs.example.test/flz'
        || ($navigation['flz']['items'][0]['external'] ?? null) !== true
        || ($navigation['flz']['items'][0]['openMode'] ?? null) !== 'same') {
        throw new RuntimeException('Der aktive externe FLZ-Link fehlt oder ist nicht gekennzeichnet.');
    }
    if (array_column($navigation['br']['items'] ?? [], 'app') !== ['orgsuite-external-br-portal', 'brtop']) {
        throw new RuntimeException('Der aktive externe BR-Link fehlt.');
    }
    if (($navigation['ds']['label'] ?? null) !== 'Datenschutz-Anwendungen') {
        throw new RuntimeException('Die DS-Standard-Menübezeichnung fehlt.');
    }
    if (array_column($navigation['ds']['items'] ?? [], 'app') !== []) {
        throw new RuntimeException('DS-Menü darf ohne aktivierte DS-Apps keine internen Ziele liefern.');
    }

    $loggedOut = new class implements IUserSession { public function getUser(): ?IUser { return null; } };
    $anonymousState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    (new SuiteAssetsListener($loggedOut, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $anonymousState, $menu))->handle(new BeforeTemplateRenderedEvent());
    if (($anonymousState->states['suite-navigation'] ?? null) !== []) {
        throw new RuntimeException('Anonyme Sitzung erhält unerwartete Suite-Menüdaten.');
    }

    $missingState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    $missingCatalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader([]), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    (new SuiteAssetsListener($session, new SuiteNavigation($missingCatalog, NavigationFixture::visibility($missingCatalog, $apps), $url, $links, $labels), $missingState, $menu))->handle(new BeforeTemplateRenderedEvent());
    if (array_column($missingState->states['suite-navigation']['flz']['items'] ?? [], 'app') !== ['orgsuite-external-flz-docs']) {
        throw new RuntimeException('Fehlender Katalog erzeugt andere als die unabhängig validierten externen FLZ-Menüdaten.');
    }

    $allApps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return true; }
    };
    $allState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    (new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $allApps), $url, $links, $labels), $allState, $menu))->handle(new BeforeTemplateRenderedEvent());
    foreach (['flz', 'br', 'ds'] as $suiteKey) {
        foreach ($allState->states['suite-navigation'][$suiteKey]['items'] ?? [] as $item) {
            if (($item['external'] ?? false) !== true && str_contains((string)($item['href'] ?? ''), '#')) {
                throw new RuntimeException('Interne Menü-href darf keine #-Notation enthalten (linkToRoute liefert sonst leere href): ' . ($item['app'] ?? '?'));
            }
        }
    }

    // menu_enabled switch tests

    // Test menu_enabled=0: No assets should be loaded
    $config->setValueString('orgsuite', 'menu_enabled', '0');
    Util::$scripts = [];
    Util::$styles = [];
    $disabledState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    $disabledListener = new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $disabledState, $menu);
    $disabledListener->handle(new BeforeTemplateRenderedEvent());
    if (Util::$scripts !== [] || Util::$styles !== []) {
        throw new RuntimeException('menu_enabled=0 darf keine Suite-Assets (Script/Style) registrieren.');
    }
    if ($disabledState->states !== []) {
        throw new RuntimeException('menu_enabled=0 darf keinen InitialState registrieren.');
    }

    // Test menu_enabled=1: Assets should be loaded
    $config->setValueString('orgsuite', 'menu_enabled', '1');
    Util::$scripts = [];
    Util::$styles = [];
    $enabledState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    $enabledListener = new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $enabledState, $menu);
    $enabledListener->handle(new BeforeTemplateRenderedEvent());
    if (Util::$scripts !== [['orgsuite', 'suite-navigation']]) {
        throw new RuntimeException('menu_enabled=1 muss Suite-Script registrieren.');
    }
    if (Util::$styles !== [['orgsuite', 'suite-navigation']]) {
        throw new RuntimeException('menu_enabled=1 muss Suite-Style registrieren.');
    }
    if (!isset($enabledState->states['suite-navigation'])) {
        throw new RuntimeException('menu_enabled=1 muss InitialState suite-navigation registrieren.');
    }

    // Test default (no saved value): Assets should be loaded
    $config->setValueString('orgsuite', 'menu_enabled', '');
    Util::$scripts = [];
    Util::$styles = [];
    $defaultState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    $defaultListener = new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $defaultState, $menu);
    $defaultListener->handle(new BeforeTemplateRenderedEvent());
    if (Util::$scripts !== [['orgsuite', 'suite-navigation']]) {
        throw new RuntimeException('Default menu_enabled muss Suite-Script registrieren.');
    }
    if (Util::$styles !== [['orgsuite', 'suite-navigation']]) {
        throw new RuntimeException('Default menu_enabled muss Suite-Style registrieren.');
    }
    if (!isset($defaultState->states['suite-navigation'])) {
        throw new RuntimeException('Default menu_enabled muss InitialState suite-navigation registrieren.');
    }

    // Gremien-Öffnung: eine konfigurierte BR-Bezeichnung benennt das BR-Quermenü.
    $labels->saveBrLabel('Personalrat');
    $gremiumState = new class implements IInitialState {
        public array $states = [];
        public function provideInitialState(string $key, $data): void { $this->states[$key] = $data; }
    };
    (new SuiteAssetsListener($session, new SuiteNavigation($targets, NavigationFixture::visibility($targets, $apps), $url, $links, $labels), $gremiumState, $menu))->handle(new BeforeTemplateRenderedEvent());
    if (($gremiumState->states['suite-navigation']['br']['label'] ?? null) !== 'Personalrat-Anwendungen') {
        throw new RuntimeException('Die konfigurierte BR-Menübezeichnung fehlt im BR-Quermenü.');
    }

    echo "OrgSuite assets listener execution tests passed\n";
}
