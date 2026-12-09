<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service {
    // Test-Override: Im Testprozess gilt jede temporäre Datei als hochgeladen.
    function is_uploaded_file(string $filename): bool { return true; }
}

namespace OCP\Files {
    class NotFoundException extends \Exception {}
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

namespace OCP\Files {
    interface IAppData {
        public function getFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder;
        public function newFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder;
    }
}

namespace OCP\Files\AppData {
    interface IAppDataFactory {
        public function get(string $appId): \OCP\Files\IAppData;
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCP\Files\IAppData;
    use OCP\Files\NotFoundException;
    use OCP\Files\SimpleFS\ISimpleFile;
    use OCP\Files\SimpleFS\ISimpleFolder;

    final class FakeFile implements ISimpleFile {
        public function __construct(private FakeFolder $folder, private string $name, private string $content) {}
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

    final class FakeFolder implements ISimpleFolder {
        /** @var array<string, FakeFile> */
        public array $files = [];
        public function fileExists(string $name): bool { return isset($this->files[$name]); }
        public function getFile(string $name): ISimpleFile {
            if (!isset($this->files[$name])) throw new NotFoundException($name);
            return $this->files[$name];
        }
        public function newFile(string $name, $content = null): ISimpleFile {
            return $this->files[$name] = new FakeFile($this, $name, (string)$content);
        }
        public function remove(string $name): void { unset($this->files[$name]); }
    }

    final class FakeAppData implements IAppData {
        /** @var array<string, FakeFolder> */
        public array $folders = [];
        public function getFolder(string $name): ISimpleFolder {
            if (!isset($this->folders[$name])) throw new NotFoundException($name);
            return $this->folders[$name];
        }
        public function newFolder(string $name): ISimpleFolder {
            return $this->folders[$name] = new FakeFolder();
        }
    }
}

namespace {
    use OCA\OrgSuite\Service\SuiteIconUploadService;
    use OCP\Files\AppData\IAppDataFactory;
    use OCP\Files\IAppData;
    use OCP\Files\NotFoundException;
    use OCP\Files\SimpleFS\ISimpleFile;
    use OCP\Files\SimpleFS\ISimpleFolder;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\assertThrows;

    // Synthetische, neutrale Test-Icons.
    $validSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="6" fill="#123456"/><text x="16" y="21" text-anchor="middle" font-size="12" fill="#fff">AD</text></svg>';
    $evilSvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>';
    $externalSvg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="https://evil.example.test/x.svg#y"/></svg>';
    $doctypeSvg = '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"/>';
    $brokenSvg = '<svg xmlns="http://www.w3.org/2000/svg"><rect></svg>';
    $png = "\x89PNG\r\n\x1a\n" . 'GARBAGEGARBAGE'; // Magic ok, aber keine validen Bilddaten
    $validPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

    // Reine Validierung: Rückgabe der Extension, Ablehnung manipulierter Inhalte.
    assertSameValue('svg', SuiteIconUploadService::validate('icon.svg', $validSvg), 'Ein sauberes SVG muss als svg erkannt werden.');
    assertSameValue('png', SuiteIconUploadService::validate('icon.png', $validPng), 'Ein valides PNG muss als png erkannt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', ''), InvalidArgumentException::class, 'Eine leere Icon-Datei muss abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', str_repeat('a', SuiteIconUploadService::MAX_BYTES + 1)), InvalidArgumentException::class, 'Übergroße Icon-Dateien müssen abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.gif', 'GIF89a' . str_repeat("\0", 32)), InvalidArgumentException::class, 'Nicht unterstützte Dateitypen müssen abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $evilSvg), InvalidArgumentException::class, 'SVG mit Skript oder Ereignis-Attributen muss abgelehnt werden.');
    $onclickSvg = '<svg xmlns="http://www.w3.org/2000/svg" onclick="alert(1)"><rect width="4" height="4"/></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $onclickSvg), InvalidArgumentException::class, 'SVG mit Ereignis-Attribut (ohne script-Tag) muss im XML-Walk abgelehnt werden.');
    $foreignObjectSvg = '<svg xmlns="http://www.w3.org/2000/svg"><foreignObject width="4" height="4"><div xmlns="http://www.w3.org/1999/xhtml">x</div></foreignObject></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $foreignObjectSvg), InvalidArgumentException::class, 'SVG mit foreignObject-Element muss im XML-Walk abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $externalSvg), InvalidArgumentException::class, 'SVG mit externen Referenzen muss abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $doctypeSvg), InvalidArgumentException::class, 'SVG mit DOCTYPE muss abgelehnt werden.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $brokenSvg), InvalidArgumentException::class, 'Ungültiges SVG-XML muss abgelehnt werden.');

    // Härtung: self-closing script, data:-URIs, externe CSS-Referenzen, SMIL-Animation
    $scriptSelfClosing = '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $scriptSelfClosing), InvalidArgumentException::class, 'Self-closing script-Element muss abgelehnt werden.');
    $dataUriSvg = '<svg xmlns="http://www.w3.org/2000/svg"><image href="data:image/svg+xml;base64,PHN2Zy8+"/></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $dataUriSvg), InvalidArgumentException::class, 'data:-URIs in href/src müssen abgelehnt werden.');
    $styleExternalSvg = '<svg xmlns="http://www.w3.org/2000/svg"><rect width="4" height="4" style="fill:url(//evil.example.test/x)"/></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $styleExternalSvg), InvalidArgumentException::class, 'Externe url()-Referenz im style-Attribut muss abgelehnt werden.');
    $styleImportSvg = '<svg xmlns="http://www.w3.org/2000/svg"><style>@import url(//evil.example.test/x.css);</style><rect width="4" height="4"/></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $styleImportSvg), InvalidArgumentException::class, '@import in style-Elementen muss abgelehnt werden.');
    $smilSvg = '<svg xmlns="http://www.w3.org/2000/svg"><a><set attributeName="onload" to="alert(1)"/></a></svg>';
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.svg', $smilSvg), InvalidArgumentException::class, 'SMIL-Animationselemente (set/animate) müssen abgelehnt werden.');
    $localCssRefSvg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g"><stop offset="0" stop-color="#fff"/></linearGradient></defs><rect width="4" height="4" fill="url(#g)"/></svg>';
    assertSameValue('svg', SuiteIconUploadService::validate('icon.svg', $localCssRefSvg), 'Lokale CSS-Fragmentreferenzen (url(#g)) müssen weiterhin erlaubt bleiben.');
    $styleLocalRefSvg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g"><stop offset="0" stop-color="#fff"/></linearGradient></defs><style>.a{fill:url(#g)}</style><rect class="a" width="4" height="4"/></svg>';
    assertSameValue('svg', SuiteIconUploadService::validate('icon.svg', $styleLocalRefSvg), 'Lokale Fragmentreferenzen in style-Elementen müssen erlaubt bleiben.');
    $styleNoUrlSvg = '<svg xmlns="http://www.w3.org/2000/svg"><style>.a{fill:#123456}</style><rect class="a" width="4" height="4"/></svg>';
    assertSameValue('svg', SuiteIconUploadService::validate('icon.svg', $styleNoUrlSvg), 'style-Elemente ohne url()-Referenz müssen erlaubt bleiben.');
    assertThrows(static fn() => SuiteIconUploadService::validate('icon.png', $png), InvalidArgumentException::class, 'PNG mit gebrochenen Bilddaten muss abgelehnt werden.');
    assertSameValue('svg', SuiteIconUploadService::validate('logo', $validSvg), 'Die Dateiendung ist optional; der Inhalt entscheidet.');

    // Ablage in der AppData: store legt genau eine Datei pro Suite ab und ersetzt bestehende.
    $factory = new class implements IAppDataFactory {
        public FakeAppData $appData;
        public function __construct() { $this->appData = new FakeAppData(); }
        public function get(string $appId): IAppData { return $this->appData; }
    };
    $service = new SuiteIconUploadService($factory);

    assertSameValue(false, $service->hasCustomIcon('flz'), 'Ohne Upload gibt es kein eigenes Icon.');
    assertSameValue(null, $service->customIconFile('flz'), 'Ohne Upload wird keine Datei geliefert.');
    assertSameValue(null, $service->customIconFile('unbekannt'), 'Eine unbekannte Suite liefert keine Icon-Datei.');
    assertThrows(static fn() => $service->store('unbekannt', []), InvalidArgumentException::class, 'Unbekannte Suites dürfen kein Icon speichern.');

    $tmp = tempnam(sys_get_temp_dir(), 'icon');
    file_put_contents($tmp, $validSvg);
    $upload = ['name' => 'logo.svg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK];
    assertSameValue('image/svg+xml', $service->store('flz', $upload), 'Ein gültiger SVG-Upload wird gespeichert.');
    assertSameValue(true, $service->hasCustomIcon('flz'), 'Nach dem Upload existiert ein eigenes FLZ-Icon.');
    assertSameValue(false, $service->hasCustomIcon('br'), 'Das BR-Icon bleibt unberührt.');
    assertSameValue($validSvg, $service->customIconFile('flz')->getContent(), 'Der gespeicherte Inhalt entspricht dem Upload.');
    assertSameValue('svg', $service->customIconFile('flz')->getExtension(), 'Die Extension wird aus dem validierten Typ abgeleitet.');

    // Erneuter Upload ersetzt das alte Icon (nur eine Datei pro Suite).
    $pngUpload = ['name' => 'logo.png', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK];
    file_put_contents($tmp, $validPng);
    $pngUpload['size'] = filesize($tmp);
    assertSameValue('image/png', $service->store('flz', $pngUpload), 'Ein PNG-Upload ersetzt das SVG.');
    assertSameValue(1, count($factory->appData->getFolder('icons')->files), 'Pro Suite existiert höchstens ein eigenes Icon.');
    assertSameValue('image/png', $service->customIconFile('flz')->getMimeType(), 'Das ersetzte Icon liefert PNG.');

    // Fehlerhafter Upload verändert nichts.
    $badUpload = ['name' => 'evil.svg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK];
    file_put_contents($tmp, $evilSvg);
    $badUpload['size'] = filesize($tmp);
    assertThrows(static fn() => $service->store('flz', $badUpload), InvalidArgumentException::class, 'Ein manipuliertes SVG darf nicht gespeichert werden.');
    assertSameValue('image/png', $service->customIconFile('flz')->getMimeType(), 'Ein abgelehnter Upload verändert das bestehende Icon nicht.');
    assertThrows(static fn() => $service->store('flz', ['name' => 'x.svg', 'tmp_name' => $tmp, 'size' => 1, 'error' => UPLOAD_ERR_PARTIAL]), InvalidArgumentException::class, 'Fehlerhafte Uploads müssen abgelehnt werden.');

    // Entfernen setzt auf das Monogramm zurück.
    assertSameValue(true, $service->remove('flz'), 'Ein vorhandenes Icon wird entfernt.');
    assertSameValue(false, $service->hasCustomIcon('flz'), 'Nach dem Entfernen gibt es kein eigenes Icon mehr.');
    assertSameValue(false, $service->remove('flz'), 'Erneutes Entfernen meldet false ohne Fehler.');

    unlink($tmp);

    echo "OrgSuite icon upload service tests passed\n";
}

