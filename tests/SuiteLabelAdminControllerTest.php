<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; }
    interface IRequest {}
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function isAdmin(string $uid): bool; }
    interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; }
}

namespace OCP\App {
    interface IAppManager {
        public function isEnabledForUser($appId, $user = null);
        public function isInstalled($appId);
    }
}

namespace OCP\Files {
    class NotFoundException extends \Exception {}
    interface IAppData {
        public function getFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder;
        public function newFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder;
    }
}

namespace OCP\Files\SimpleFS {
    interface ISimpleFile {
        public function getName(): string;
        public function getContent(): string;
        public function delete(): void;
        public function getExtension(): string;
    }
    interface ISimpleFolder {
        public function fileExists(string $name): bool;
        public function getFile(string $name): ISimpleFile;
        public function newFile(string $name, $content = null): ISimpleFile;
    }
}

namespace OCP\Files\AppData {
    interface IAppDataFactory { public function get(string $appId): \OCP\Files\IAppData; }
}

namespace OCP\AppFramework { class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} } }
namespace OCP\AppFramework\Http { final class JSONResponse { public function __construct(public mixed $data = [], public int $status = 200) {} } }
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Controller\SuiteLabelAdminController;
    use OCA\OrgSuite\Service\SuiteAvailabilityService;
    use OCA\OrgSuite\Service\SuiteIconUploadService;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use OCP\Files\AppData\IAppDataFactory;
    use OCP\Files\IAppData;
    use OCP\Files\NotFoundException;
    use OCP\Files\SimpleFS\ISimpleFile;
    use OCP\Files\SimpleFS\ISimpleFolder;
    use OCP\IAppConfig;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    final class EmptyIconFolder implements ISimpleFolder {
        public function fileExists(string $name): bool { return false; }
        public function getFile(string $name): ISimpleFile { throw new NotFoundException($name); }
        public function newFile(string $name, $content = null): ISimpleFile { throw new \LogicException('kein Upload im Label-Test'); }
    }
    final class EmptyIconAppData implements IAppData {
        public function getFolder(string $name): ISimpleFolder { return new EmptyIconFolder(); }
        public function newFolder(string $name): ISimpleFolder { return new EmptyIconFolder(); }
    }
    final class EmptyIconFactory implements IAppDataFactory {
        public function get(string $appId): IAppData { return new EmptyIconAppData(); }
    }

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
    $apps = new class implements IAppManager {
        public array $installed = ['flzurlaub', 'brtop', 'flz_permission_matrix'];
        public function isEnabledForUser($appId, $user = null): bool { return false; }
        public function isInstalled($appId): bool { return in_array($appId, $this->installed, true); }
    };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName . '/' . ($arguments['suite'] ?? ''); }
    };
    $service = new SuiteLabelSettingsService($config);
    $availability = new SuiteAvailabilityService($apps, new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N())));
    $uploads = new SuiteIconUploadService(new EmptyIconFactory());

    $build = static fn(IUserSession $s): SuiteLabelAdminController => new SuiteLabelAdminController($request, $s, $groups, $service, $availability, $uploads, $url, new \OCA\OrgSuite\Tests\Support\FakeL10N());

    $denied = $build($session($member));
    assertSameValue(403, $denied->settings()->status, 'Nichtadmins dürfen die Suite-Bezeichnungen nicht lesen.');
    assertSameValue(403, $denied->save('Verboten', 'Verboten')->status, 'Nichtadmins dürfen die Suite-Bezeichnungen nicht speichern.');
    assertSameValue('Filzmann', $service->flzLabel(), 'Ein verweigerter Schreibzugriff hat die FLZ-Bezeichnung verändert.');
    assertSameValue('BR', $service->brLabel(), 'Ein verweigerter Schreibzugriff hat die BR-Bezeichnung verändert.');

    $anonymous = $build($session(null));
    assertSameValue(403, $anonymous->save('Verboten', 'Verboten')->status, 'Anonyme Schreibzugriffe müssen abgewiesen werden.');

    $allowed = $build($session($admin));
    assertSameValue(200, $allowed->save('FLZ Demo', 'Personalrat', 'Datenschutz X')->status, 'Admins können gültige Suite-Bezeichnungen speichern.');
    assertSameValue('FLZ Demo', $allowed->settings()->data['flzLabel'] ?? null, 'Admins lesen nicht den gespeicherten FLZ-Stand.');
    assertSameValue('Personalrat', $allowed->settings()->data['brLabel'] ?? null, 'Admins lesen nicht den gespeicherten BR-Stand.');
    assertSameValue('Datenschutz X', $allowed->settings()->data['dsLabel'] ?? null, 'Admins lesen nicht den gespeicherten DS-Stand.');

    // settings() meldet pro Suite Verfügbarkeit, Icon-Status und Icon-URL.
    $settings = $allowed->settings()->data['suites'] ?? null;
    if (!is_array($settings)
        || ($settings['flz']['available'] ?? null) !== true || ($settings['br']['available'] ?? null) !== true
        || ($settings['flz']['customIcon'] ?? null) !== false
        || ($settings['flz']['iconUrl'] ?? null) !== '/route/orgsuite.icon.show/flz') {
        throw new RuntimeException('Die Suite-Verfügbarkeit und Icon-Informationen fehlen in den Settings.');
    }

    // Teilweises Speichern: nur übergebene Bezeichnungen werden persistiert.
    assertSameValue(200, $allowed->save(null, 'BR Gremien')->status, 'Nur die BR-Bezeichnung darf ohne FLZ-Parameter gespeichert werden.');
    assertSameValue('FLZ Demo', $service->flzLabel(), 'Ein null-FLZ-Parameter verändert die FLZ-Bezeichnung nicht.');
    assertSameValue('BR Gremien', $service->brLabel(), 'Die BR-Bezeichnung wurde gespeichert.');

    // Nicht verfügbare Suite: 400 ohne Side-Effect.
    $apps->installed = ['flzurlaub'];
    $blocked = $allowed->save(null, 'Anderes Gremium');
    $blockedDs = $allowed->save(null, null, 'Anderes DS');
    assertSameValue(400, $blockedDs->status, 'Eine nicht verfügbare DS-Suite muss mit 400 abgelehnt werden.');
    assertSameValue('Datenschutz X', $service->dsLabel(), 'Ein abgelehnter DS-Schreibzugriff hat den gespeicherten DS-Stand verändert.');
    assertSameValue(400, $blocked->status, 'Eine nicht verfügbare Suite muss mit 400 abgelehnt werden.');
    assertSameValue('BR Gremien', $service->brLabel(), 'Ein abgelehnter Schreibzugriff hat den gespeicherten BR-Stand verändert.');
    $settings = $allowed->settings()->data['suites'] ?? [];
    if (($settings['br']['available'] ?? null) !== false || ($settings['flz']['available'] ?? null) !== true || ($settings['ds']['available'] ?? null) !== false) {
        throw new RuntimeException('Die Verfügbarkeit spiegelt die installierten Katalog-Apps nicht korrekt.');
    }
    $apps->installed = ['flzurlaub', 'brtop'];

    $invalid = $allowed->save('', null);
    assertSameValue(400, $invalid->status, 'Eine leere Bezeichnung muss als Validierungsfehler beantwortet werden.');
    assertSameValue('FLZ Demo', $service->flzLabel(), 'Ein ungültiger Request hat den gespeicherten FLZ-Stand verändert.');
    $invalidBr = $allowed->save(null, '');
    assertSameValue(400, $invalidBr->status, 'Eine leere BR-Bezeichnung muss als Validierungsfehler beantwortet werden.');
    assertSameValue('BR Gremien', $service->brLabel(), 'Ein ungültiger Request hat den gespeicherten BR-Stand verändert.');

    echo "OrgSuite suite label admin controller tests passed\n";
}
