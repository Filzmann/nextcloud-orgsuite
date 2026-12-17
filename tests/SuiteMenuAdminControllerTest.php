<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
    interface IRequest {}
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function isAdmin(string $uid): bool; }
}
namespace OCP\AppFramework { class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} } }
namespace OCP\AppFramework\Http { final class JSONResponse { public function __construct(public mixed $data = [], public int $status = 200) {} } }
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\Controller\SuiteMenuAdminController;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCP\IAppConfig;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUser;
    use OCP\IUserSession;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $request = new class implements IRequest {};
    $admin = new class implements IUser { public function getUID(): string { return 'admin-user'; } };
    $member = new class implements IUser { public function getUID(): string { return 'normal-user'; } };
    $session = static fn(?IUser $user): IUserSession => new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $groups = new class implements IGroupManager { public function isAdmin(string $uid): bool { return $uid === 'admin-user'; } };
    $service = new SuiteMenuSettingsService($config);

    assertSameValue(true, $service->menuEnabled(), 'Default von menu_enabled muss true (Menü an) sein.');

    $denied = new SuiteMenuAdminController($request, $session($member), $groups, $service, new \OCA\OrgSuite\Tests\Support\FakeL10N());
    assertSameValue(403, $denied->settings()->status, 'Nichtadmins dürfen den Suite-Menü-Schalter nicht lesen.');
    assertSameValue(403, $denied->save('0')->status, 'Nichtadmins dürfen den Suite-Menü-Schalter nicht speichern.');
    assertSameValue(true, $service->menuEnabled(), 'Ein verweigerter Schreibzugriff hat den Schalter verändert.');

    $anonymous = new SuiteMenuAdminController($request, $session(null), $groups, $service, new \OCA\OrgSuite\Tests\Support\FakeL10N());
    assertSameValue(403, $anonymous->save('0')->status, 'Anonyme Schreibzugriffe müssen abgewiesen werden.');

    $allowed = new SuiteMenuAdminController($request, $session($admin), $groups, $service, new \OCA\OrgSuite\Tests\Support\FakeL10N());
    assertSameValue(200, $allowed->settings()->status, 'Admins können den Schalter lesen.');
    assertSameValue(true, $allowed->settings()->data['menuEnabled'] ?? null, 'Default-Antwort muss menuEnabled=true liefern.');

    assertSameValue(200, $allowed->save('0')->status, 'Admins können menu_enabled=0 speichern.');
    assertSameValue(false, $allowed->settings()->data['menuEnabled'] ?? null, 'Save/Load-Roundtrip: menu_enabled=0 muss als false gelesen werden.');
    assertSameValue(false, $service->menuEnabled(), 'Der Service liest menu_enabled=0 als false.');

    assertSameValue(200, $allowed->save('1')->status, 'Admins können menu_enabled=1 speichern.');
    assertSameValue(true, $allowed->settings()->data['menuEnabled'] ?? null, 'Save/Load-Roundtrip: menu_enabled=1 muss als true gelesen werden.');

    $invalid = $allowed->save('yes');
    assertSameValue(400, $invalid->status, 'Nur 1 und 0 sind als Wert akzeptiert; alles andere ist ein Validierungsfehler.');
    assertSameValue(true, $service->menuEnabled(), 'Ein ungültiger Request hat den gespeicherten Stand verändert.');

    echo "OrgSuite suite menu admin controller tests passed\n";
}
