<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service {
    // Test-Override: Im Testprozess gilt jede temporäre Datei als hochgeladen.
    function is_uploaded_file(string $filename): bool { return true; }
}

namespace OCP {
    interface IRequest {
        public function getHeader(string $name): string;
        public function getUploadedFile(string $key);
    }
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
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
        public function getSize(): int|float;
        public function getETag(): string;
        public function getMTime(): int;
        public function getContent(): string;
        public function putContent($data): void;
        public function delete(): void;
        public function getMimeType(): string;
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

namespace OCP\AppFramework {
    class Controller { public function __construct(string $appName, protected \OCP\IRequest $request) {} }
}

namespace OCP\AppFramework\Http {
    final class JSONResponse {
        public function __construct(public mixed $data = [], public int $status = 200) {}
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCP\Files\AppData\IAppDataFactory;
    use OCP\Files\IAppData;
    use OCP\Files\NotFoundException;
    use OCP\Files\SimpleFS\ISimpleFile;
    use OCP\Files\SimpleFS\ISimpleFolder;

    final class FakeIconFile implements ISimpleFile {
        public function __construct(private FakeIconFolder $folder, private string $name, private string $content) {}
        public function getName(): string { return $this->name; }
        public function getSize(): int|float { return strlen($this->content); }
        public function getETag(): string { return '"' . md5($this->content) . '"'; }
        public function getMTime(): int { return time(); }
        public function getContent(): string { return $this->content; }
        public function putContent($data): void { $this->content = (string)$data; }
        public function delete(): void { $this->folder->remove($this->name); }
        public function getMimeType(): string { return str_ends_with($this->name, '.svg') ? 'image/svg+xml' : 'image/png'; }
        public function getExtension(): string { return pathinfo($this->name, PATHINFO_EXTENSION); }
    }

    final class FakeIconFolder implements ISimpleFolder {
        /** @var array<string, FakeIconFile> */
        public array $files = [];
        public function fileExists(string $name): bool { return isset($this->files[$name]); }
        public function getFile(string $name): ISimpleFile {
            if (!isset($this->files[$name])) throw new NotFoundException($name);
            return $this->files[$name];
        }
        public function newFile(string $name, $content = null): ISimpleFile {
            return $this->files[$name] = new FakeIconFile($this, $name, (string)$content);
        }
        public function remove(string $name): void { unset($this->files[$name]); }
    }

    final class FakeIconAppData implements IAppData {
        /** @var array<string, FakeIconFolder> */
        public array $folders = [];
        public function getFolder(string $name): ISimpleFolder {
            if (!isset($this->folders[$name])) throw new NotFoundException($name);
            return $this->folders[$name];
        }
        public function newFolder(string $name): ISimpleFolder {
            return $this->folders[$name] = new FakeIconFolder();
        }
    }

    final class FakeIconAppDataFactory implements IAppDataFactory {
        public FakeIconAppData $appData;
        public function __construct() { $this->appData = new FakeIconAppData(); }
        public function get(string $appId): IAppData { return $this->appData; }
    }
}

namespace {
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\AppInfo\Application;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Controller\SuiteIconAdminController;
    use OCA\OrgSuite\Service\SuiteAvailabilityService;
    use OCA\OrgSuite\Service\SuiteIconUploadService;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use OCP\AppFramework\Http\JSONResponse;
    use OCP\Files\AppData\IAppDataFactory;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUser;
    use OCP\IUserSession;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $validSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="6" fill="#123456"/></svg>';
    $evilSvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>';

    $request = new class implements IRequest {
        public array $files = [];
        public function getHeader(string $name): string { return ''; }
        public function getUploadedFile(string $key) { return $this->files[$key] ?? null; }
    };
    $admin = new class implements IUser { public function getUID(): string { return 'admin-user'; } };
    $member = new class implements IUser { public function getUID(): string { return 'normal-user'; } };
    $session = static fn(?IUser $user): IUserSession => new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $groups = new class implements IGroupManager { public function isAdmin(string $uid): bool { return $uid === 'admin-user'; } };
    $apps = new class implements IAppManager {
        public array $installed = ['flzurlaub', 'brtop'];
        public function isEnabledForUser($appId, $user = null): bool { return false; }
        public function isInstalled($appId): bool { return in_array($appId, $this->installed, true); }
    };
    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $availability = new SuiteAvailabilityService($apps, $catalog);
    $factory = new FakeIconAppDataFactory();
    $uploads = new SuiteIconUploadService($factory);
    $l10n = new \OCA\OrgSuite\Tests\Support\FakeL10N();

    $controller = static fn(IUserSession $s): SuiteIconAdminController => new SuiteIconAdminController($request, $s, $groups, $uploads, $availability, $l10n);

    // Nichtadmins und anonyme Sitzungen dürfen weder hochladen noch entfernen.
    assertSameValue(403, $controller($session($member))->save('flz')->status, 'Nichtadmins dürfen keine Icons hochladen.');
    assertSameValue(403, $controller($session($member))->delete('flz')->status, 'Nichtadmins dürfen keine Icons entfernen.');
    assertSameValue(403, $controller($session(null))->save('flz')->status, 'Anonyme Uploads müssen abgewiesen werden.');

    // Unbekannte Suite und nicht verfügbare Suite werden abgelehnt, ohne etwas zu speichern.
    $admin = $controller($session($admin = new class implements IUser { public function getUID(): string { return 'admin-user'; } }));
    assertSameValue(400, $admin->save('unbekannt')->status, 'Unbekannte Suites müssen abgelehnt werden.');
    $apps->installed = ['flzurlaub'];
    assertSameValue(400, $admin->save('br')->status, 'Nicht verfügbare Suites dürfen keine Icons speichern.');
    assertSameValue(400, $admin->delete('br')->status, 'Nicht verfügbare Suites dürfen keine Icons entfernen.');
    $apps->installed = ['flzurlaub', 'brtop'];

    // Fehlender oder manipulierter Upload wird abgelehnt ohne Side-Effect.
    assertSameValue(400, $admin->save('flz')->status, 'Ein Upload ohne Datei muss abgelehnt werden.');
    $tmp = tempnam(sys_get_temp_dir(), 'icon');
    file_put_contents($tmp, $evilSvg);
    $request->files['icon'] = ['name' => 'evil.svg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK];
    assertSameValue(400, $admin->save('flz')->status, 'Ein manipuliertes SVG darf nicht gespeichert werden.');
    assertSameValue(false, $uploads->hasCustomIcon('flz'), 'Ein abgelehnter Upload legt kein Icon an.');

    // Gültiger Upload wird gespeichert und gemeldet.
    file_put_contents($tmp, $validSvg);
    $request->files['icon'] = ['name' => 'logo.svg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK];
    $saved = $admin->save('flz');
    assertSameValue(200, $saved->status, 'Ein gültiger SVG-Upload muss angenommen werden.');
    assertSameValue(['suite' => 'flz', 'mime' => 'image/svg+xml', 'customIcon' => true], $saved->data, 'Der Upload meldet Suite, Mime-Typ und customIcon.');
    assertSameValue(true, $uploads->hasCustomIcon('flz'), 'Das Icon ist nach dem Upload vorhanden.');

    // Entfernen ohne vorhandenes Icon ist 404, danach 200 und Icon weg.
    assertSameValue(404, $admin->delete('br')->status, 'Entfernen ohne Icon muss 404 liefern.');
    $deleted = $admin->delete('flz');
    assertSameValue(200, $deleted->status, 'Entfernen eines vorhandenen Icons muss gelingen.');
    assertSameValue(['suite' => 'flz', 'customIcon' => false], $deleted->data, 'Nach dem Entfernen ist kein eigenes Icon mehr vorhanden.');
    assertSameValue(false, $uploads->hasCustomIcon('flz'), 'Das Icon ist nach dem Entfernen entfernt.');

    unlink($tmp);

    echo "OrgSuite suite icon admin controller tests passed\n";
}
