<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service {
    // Test-Override: Im Testprozess gilt jede temporäre Datei als hochgeladen.
    function is_uploaded_file(string $filename): bool { return true; }
}

namespace OCP {
    interface IRequest { public function getHeader(string $name): string; }
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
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
    class Controller {
        public function __construct(string $appName, protected \OCP\IRequest $request) {}
    }
}

namespace OCP\AppFramework {
    class Http { public const STATUS_OK = 200; public const STATUS_NOT_MODIFIED = 304; }
}

namespace OCP\AppFramework\Http {
    class Response {
        public function __construct(protected int $status = Http::STATUS_OK, protected array $headers = []) {}
        public function addHeader(string $name, string $value): static { $this->headers[$name] = $value; return $this; }
        public function setHeaders(array $headers): static { $this->headers = $headers; return $this; }
        public function getHeaders(): array { return $this->headers; }
        public function getStatus(): int { return $this->status; }
        public function render(): string { return ''; }
    }
    class NotFoundResponse extends Response {
        public function __construct() { parent::__construct(404, []); }
    }
    class FileDisplayResponse extends Response {
        public function __construct(public \OCP\Files\SimpleFS\ISimpleFile $file, int $status = Http::STATUS_OK, array $headers = []) {
            parent::__construct($status, $headers);
        }
        public function render(): string { return $this->file->getContent(); }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoAdminRequired {}
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoCSRFRequired {}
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
    use OCA\OrgSuite\Controller\IconController;
    use OCA\OrgSuite\Http\SvgResponse;
    use OCA\OrgSuite\Service\SuiteIconService;
    use OCA\OrgSuite\Service\SuiteIconUploadService;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCP\AppFramework\Http\Attribute\NoAdminRequired;
    use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
    use OCP\AppFramework\Http\FileDisplayResponse;
    use OCP\AppFramework\Http\NotFoundResponse;
    use OCP\IAppConfig;
    use OCP\IRequest;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $labels = new SuiteLabelSettingsService($config);
    $icons = new SuiteIconService($labels);
    $factory = new FakeIconAppDataFactory();
    $uploads = new SuiteIconUploadService($factory);

    $request = new class implements IRequest {
        public string $ifNoneMatch = '';
        public function getHeader(string $name): string { return $name === 'If-None-Match' ? $this->ifNoneMatch : ''; }
    };
    $controller = new IconController($request, $icons, $uploads);

    // Der Icon-Endpunkt ist für angemeldete Personen ohne Adminrecht und ohne CSRF-Token erreichbar.
    $method = new ReflectionMethod(IconController::class, 'show');
    $attributes = array_map(static fn(ReflectionAttribute $a): string => $a->getName(), $method->getAttributes());
    if (!in_array(NoAdminRequired::class, $attributes, true) || !in_array(NoCSRFRequired::class, $attributes, true)) {
        throw new RuntimeException('Der Icon-Endpunkt muss NoAdminRequired und NoCSRFRequired tragen.');
    }

    $response = $controller->show('flz');
    if (!$response instanceof SvgResponse || $response->getStatus() !== 200) {
        throw new RuntimeException('Das FLZ-Icon wird nicht als 200-SVG ausgeliefert.');
    }
    $headers = $response->getHeaders();
    if (($headers['Content-Type'] ?? '') !== 'image/svg+xml; charset=utf-8') {
        throw new RuntimeException('Das Icon muss den Content-Type image/svg+xml liefern.');
    }
    if (str_contains($response->render(), '>FLZ</text>') === false) {
        throw new RuntimeException('Ohne Organisationsnamen muss das Icon FLZ zeigen.');
    }
    if (!isset($headers['ETag']) || !str_contains($headers['Cache-Control'] ?? '', 'no-cache')) {
        throw new RuntimeException('Das Icon muss revalidierbar gecacht werden, damit Namensänderungen sofort greifen.');
    }

    $labels->saveFlzLabel('Ambulante Dienste');
    $ad = $controller->show('flz');
    if (!str_contains($ad->render(), '>AD</text>')) {
        throw new RuntimeException('Ambulante Dienste muss das Icon AD liefern.');
    }
    if (!str_contains($controller->show('br')->render(), '>BR</text>')) {
        throw new RuntimeException('Ohne Gremien-Bezeichnung muss die BR-Suite das Icon BR liefern.');
    }
    $labels->saveBrLabel('Personalrat');
    if (!str_contains($controller->show('br')->render(), '>P</text>')) {
        throw new RuntimeException('Eine konfigurierte Gremien-Bezeichnung muss das BR-Icon als deren Monogramm liefern.');
    }

    // Revalidierung: unverändertes Icon wird mit 304 beantwortet.
    $request->ifNoneMatch = $ad->getHeaders()['ETag'];
    $notModified = $controller->show('flz');
    if ($notModified->getStatus() !== 304 || $notModified->render() !== '') {
        throw new RuntimeException('Ein passender If-None-Match muss mit 304 und leerem Body beantwortet werden.');
    }

    // Fremde oder manipulierte Suite-Parameter liefern kein Icon.
    $missing = $controller->show('fluffy');
    if (!$missing instanceof NotFoundResponse || $missing->getStatus() !== 404) {
        throw new RuntimeException('Eine unbekannte Suite muss mit 404 abgelehnt werden.');
    }

    // Ein hochgeladenes eigenes Icon wird statt des Monogramms ausgeliefert — inkl. CSP gegen Skriptausführung.
    $tmp = tempnam(sys_get_temp_dir(), 'icon');
    $customSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="6" fill="#123456"/></svg>';
    file_put_contents($tmp, $customSvg);
    $uploads->store('flz', ['name' => 'logo.svg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK]);
    unlink($tmp);
    $custom = $controller->show('flz');
    if (!$custom instanceof FileDisplayResponse || $custom->getStatus() !== 200) {
        throw new RuntimeException('Ein hochgeladenes Icon muss als 200-FileDisplayResponse ausgeliefert werden.');
    }
    $customHeaders = $custom->getHeaders();
    if (($customHeaders['Content-Type'] ?? '') !== 'image/svg+xml'
        || ($customHeaders['Content-Security-Policy'] ?? '') === ''
        || !str_contains($customHeaders['Cache-Control'] ?? '', 'no-cache')) {
        throw new RuntimeException('Ein hochgeladenes Icon braucht Content-Type, CSP und no-cache.');
    }
    if ($custom->render() !== $customSvg) {
        throw new RuntimeException('Das hochgeladene Icon muss byte-identisch ausgeliefert werden.');
    }
    // Die BR-Suite ohne Upload liefert weiterhin das Monogramm (hier Personalrat → P).
    if (!str_contains($controller->show('br')->render(), '>P</text>')) {
        throw new RuntimeException('Ohne Upload muss die BR-Suite das Monogramm liefern.');
    }
    // Entferntes Upload-Icon fällt auf das Monogramm zurück.
    $uploads->remove('flz');
    $request->ifNoneMatch = '';
    if (!str_contains($controller->show('flz')->render(), '>AD</text>')) {
        throw new RuntimeException('Nach dem Entfernen muss das Monogramm-Icon greifen.');
    }

    echo "OrgSuite icon controller tests passed\n";
}

