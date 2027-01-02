<?php

declare(strict_types=1);

namespace Psr\Log
{
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {}
    }
}

namespace OCP\EventDispatcher
{
    if (!class_exists(Event::class)) {
        class Event {}
    }
}

namespace OCP\App
{
    if (!interface_exists(IAppManager::class)) { interface IAppManager {} }
}

namespace OCP
{
    if (!interface_exists(IUser::class)) { interface IUser {} }
    if (!interface_exists(IUserSession::class)) { interface IUserSession {} }
    if (!interface_exists(IUserManager::class)) { interface IUserManager {} }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager {} }
    if (!interface_exists(IGroup::class)) { interface IGroup {} }
    if (!interface_exists(IAppManager::class)) { interface IAppManager {} }
    if (!interface_exists(IAppConfig::class)) { interface IAppConfig {} }
}

namespace OCP\AppFramework
{
    if (!class_exists(App::class)) {
        class App { public function __construct(string $appId, array $urlParams = []) {} }
    }
}

namespace OCP\AppFramework\Bootstrap
{
    if (!interface_exists(IBootstrap::class)) {
        interface IBootstrap {}
    }
    if (!interface_exists(IRegistrationContext::class)) {
        interface IRegistrationContext {
            public function registerEventListener(string $event, string $listener): void;
            public function registerCapability(string $capability): void;
            public function registerService(string $name, callable $factory): void;
        }
    }
    if (!interface_exists(IBootContext::class)) {
        interface IBootContext {}
    }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\OrgSuite\AppInfo\Application;
    use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
    use OCA\OrgSuite\Service\AccountPreview;
    use OCA\OrgSuite\Service\ExternalLinkSettingsService;
    use OCA\OrgSuite\Service\PreviewAccess;
    use OCA\OrgSuite\Service\ProductFamilyReader;
    use OCP\AppFramework\Bootstrap\IBootContext;
    use OCP\AppFramework\Bootstrap\IRegistrationContext;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $logger = new class implements \Psr\Log\LoggerInterface {
        public array $warnings = [];
        public function warning($message, array $context = []): void { $this->warnings[] = (string)$message; }
    };
    $user = new class implements \OCP\IUser {
        public function getUID(): string { return 'admin'; }
    };

    // 1) Application-Bootstrap: ProductFamilyReader-Factory deckt Erfolgs- und Fehlerpfad ab.
    $registration = new class implements IRegistrationContext {
        public array $factories = [];
        public function registerEventListener(string $event, string $listener): void {}
        public function registerCapability(string $capability): void {}
        public function registerService(string $name, callable $factory): void { $this->factories[$name] = $factory; }
    };
    (new Application())->register($registration);
    (new Application())->boot(new class implements IBootContext {});
    $factory = $registration->factories[ProductFamilyReader::class] ?? null;
    if ($factory === null) throw new RuntimeException('ProductFamilyReader-Factory wurde nicht registriert.');
    $okContainer = new class {
        public function get(string $class) { return new \OC\CapabilitiesManager(); }
    };
    assertSameValue([], $factory($okContainer)->menuTargetsByFamily()['flz'], 'Factory mit CapabilitiesManager muss leere FLZ-Ziele liefern.');
    $brokenContainer = new class {
        public function get(string $class) { throw new RuntimeException('kein DI'); }
    };
    assertSameValue(['flz' => [], 'br' => [], 'ds' => []], $factory($brokenContainer)->menuTargetsByFamily(), 'Factory muss bei fehlendem CapabilitiesManager fail-closed null liefern.');

    // 2) RegisterSuiteViewProvidersEvent: ungültige App-ID wird verworfen, doppelte Registrierung wird null.
    $event = new RegisterSuiteViewProvidersEvent();
    $event->register('INVALID-ID', static fn () => ['visible' => true, 'sections' => [], 'complete' => true]);
    assertSameValue(false, $event->hasRegistration('INVALID-ID'), 'Ungültige App-ID darf nicht registriert werden.');
    $event->register('flzcalendar', static fn () => ['visible' => true, 'sections' => [], 'complete' => true]);
    assertSameValue(true, $event->hasRegistration('flzcalendar'), 'Gültige App-ID muss registriert sein.');
    $event->register('flzcalendar', static fn () => ['visible' => false, 'sections' => [], 'complete' => false]);
    assertSameValue(null, $event->provider('flzcalendar'), 'Doppelte Registrierung muss den Provider annullieren.');

    // 3) PreviewAccess: Fehler im GroupManager ist fail-closed false und wird geloggt.
    $throwingGroups = new class implements \OCP\IGroupManager {
        public function isAdmin(string $uid): bool { throw new RuntimeException('kaputt'); }
        public function getUserGroupIds(\OCP\IUser $user): array { throw new RuntimeException('kaputt'); }
    };
    assertSameValue(false, (new PreviewAccess($throwingGroups, $logger))->canSeeAllApps($user), 'Throw im GroupManager muss fail-closed false liefern.');
    assertSameValue(1, count($logger->warnings), 'Der Fehler muss geloggt werden.');

    // 4) AccountPreview: Throw aus dem UserManager landet im 503-Pfad.
    $session = new class($user) implements \OCP\IUserSession {
        public function __construct(private \OCP\IUser $u) {}
        public function getUser(): ?\OCP\IUser { return $this->u; }
    };
    $throwingUsers = new class implements \OCP\IUserManager {
        public function get(string $uid): ?\OCP\IUser { throw new RuntimeException('DB weg'); }
    };
    $adminGroups = new class implements \OCP\IGroupManager {
        public function isAdmin(string $uid): bool { return true; }
        public function get(string $gid): ?\OCP\IGroup { return null; }
        public function getUserGroupIds(\OCP\IUser $user): array { return []; }
    };
    $allAccess = new PreviewAccess($adminGroups, $logger);
    $mk = static fn (string $class) => (new ReflectionClass($class))->newInstanceWithoutConstructor();
    $apps = new class implements \OCP\App\IAppManager {};
    $preview = new AccountPreview($session, $throwingUsers, $allAccess, $apps, $mk(\OCA\OrgSuite\Service\SuiteNavigation::class), $mk(\OCA\OrgSuite\Service\SuiteVisibility::class), $mk(ProductFamilyReader::class), $mk(\OCA\OrgSuite\Service\SuiteMenuSettingsService::class), $logger);
    assertSameValue(['status' => 503, 'params' => []], $preview->view('someone'), 'Throw im UserManager muss 503 liefern.');

    // 5) ExternalLinkSettingsService: ungültige Menüreihenfolge wird abgelehnt.
    $config = new class implements \OCP\IAppConfig {};
    $service = new ExternalLinkSettingsService($config, $logger);
    $links = [['id' => 'l1', 'suite' => 'flz', 'label' => 'L', 'url' => 'https://example.org', 'active' => true, 'openMode' => 'new']];
    try {
        $service->saveConfiguration($links, ['flz' => 'keinliste', 'br' => [], 'ds' => []], []);
        throw new RuntimeException('Nicht-listige Reihenfolge muss abgelehnt werden.');
    } catch (InvalidArgumentException $e) {
        assertSameValue('Die gemeinsame Menüreihenfolge ist ungültig.', $e->getMessage(), 'Nicht-listige Suite-Reihenfolge muss die passende Meldung werfen.');
    }
    try {
        $service->saveConfiguration($links, ['flz' => ['l1', 'l1'], 'br' => [], 'ds' => []], []);
        throw new RuntimeException('Doppelte Schlüssel müssen abgelehnt werden.');
    } catch (InvalidArgumentException $e) {
        assertSameValue('Die gemeinsame Menüreihenfolge enthält einen ungültigen oder doppelten Schlüssel.', $e->getMessage(), 'Doppelter Schlüssel muss die passende Meldung werfen.');
    }

    echo "OpenWorkErrorPathCoverageTest: OK\n";
}
