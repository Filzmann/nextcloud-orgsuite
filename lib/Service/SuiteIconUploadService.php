<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;

/**
 * Zweck: Speichert pro Suite (flz/br) genau ein admin-hochgeladenes Icon in der
 * app-eigenen AppData (Ordner 'icons') und liefert es für den Icon-Endpunkt aus.
 * Vertrag: Nur SVG oder PNG bis 256 KB; SVG wird strikt auf Skript-, DOCTYPE- und
 * externe Inhalte geprüft. Ein Upload ersetzt ein vorhandenes Icon derselben Suite;
 * ohne Upload greift das Monogramm-Icon. Pfade werden nur aus whitelisten Suite + Ext
 * zusammengesetzt.
 */
final class SuiteIconUploadService {
    public const MAX_BYTES = 262144;
    public const MAX_PNG_DIMENSION = 512;
    public const SUITES = [
        'flz',
        'br',
        'ds',
    ];
    private const FOLDER = 'icons';
    private const EXTENSIONS = [
        'svg',
        'png',
    ];

    public function __construct(private IAppDataFactory $appDataFactory) {}

    public function hasCustomIcon(string $suite): bool {
        return $this->customIconFile($suite) !== null;
    }

    public function customIconFile(string $suite): ?ISimpleFile {
        if (!in_array($suite, self::SUITES, true)) {
            return null;
        }
        $folder = $this->folder();
        foreach (self::EXTENSIONS as $extension) {
            $name = $suite . '.' . $extension;
            if ($folder->fileExists($name)) {
                return $folder->getFile($name);
            }
        }
        return null;
    }

    /** @param array<string, mixed> $upload $_FILES-Eintrag des Feldes 'icon' @return string Mime-Typ des gespeicherten Icons */
    public function store(string $suite, array $upload): string {
        $this->assertSuite($suite);
        $error = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        $tmp = (string)($upload['tmp_name'] ?? '');
        if ($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new InvalidArgumentException('Die Icon-Datei fehlt oder ist leer.');
        }
        $content = (string)file_get_contents($tmp);
        $extension = self::validate((string)($upload['name'] ?? ''), $content);

        $folder = $this->folder();
        foreach (self::EXTENSIONS as $oldExtension) {
            $oldName = $suite . '.' . $oldExtension;
            if ($folder->fileExists($oldName)) {
                $folder->getFile($oldName)->delete();
            }
        }
        $folder->newFile($suite . '.' . $extension, $content);

        return $extension === 'svg' ? 'image/svg+xml' : 'image/png';
    }

    public function remove(string $suite): bool {
        $this->assertSuite($suite);
        $folder = $this->folder();
        $removed = false;
        foreach (self::EXTENSIONS as $extension) {
            $name = $suite . '.' . $extension;
            if ($folder->fileExists($name)) {
                $folder->getFile($name)->delete();
                $removed = true;
            }
        }
        return $removed;
    }

    /** Prüft den Icon-Inhalt und liefert die abgeleitete Extension ('svg'|'png'). */
    public static function validate(string $name, string $content): string {
        if ($content === '') {
            throw new InvalidArgumentException('Die Icon-Datei fehlt oder ist leer.');
        }
        if (strlen($content) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Die Icon-Datei darf höchstens 256 KB groß sein.');
        }
        if (str_starts_with($content, "\x89PNG\r\n\x1a\n")) {
            return self::validatePng($content);
        }
        $withoutBom = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (str_starts_with(ltrim($withoutBom), '<')) {
            return self::validateSvg($content);
        }
        throw new InvalidArgumentException('Nur SVG- oder PNG-Icons sind zulässig.');
    }

    private static function validatePng(string $content): string {
        $info = @getimagesizefromstring($content);
        if ($info === false || ($info['mime'] ?? '') !== 'image/png'
            || $info[0] < 1 || $info[1] < 1
            || $info[0] > self::MAX_PNG_DIMENSION || $info[1] > self::MAX_PNG_DIMENSION) {
            throw new InvalidArgumentException('Das PNG-Icon ist ungültig oder zu groß (maximal 512 × 512 Pixel).');
        }
        return 'png';
    }

    private const SVG_FORBIDDEN_ELEMENTS = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'animate', 'set', 'animatetransform', 'animemotion'];

    private static function validateSvg(string $content): string {
        if (preg_match('/<!DOCTYPE/i', $content) === 1
            || preg_match('/<script[\s\/>]/i', $content) === 1
            || stripos($content, 'javascript:') !== false) {
            throw new InvalidArgumentException('Das SVG-Icon darf keine DOCTYPE-, Skript- oder Ereignis-Inhalte enthalten.');
        }
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false || $xml->getName() !== 'svg') {
            throw new InvalidArgumentException('Die Icon-Datei ist kein gültiges SVG.');
        }

        $walk = static function (\SimpleXMLElement $element) use (&$walk): void {
            $namespaces = $element->getNamespaces(true);
            $namespaces[] = null;
            foreach ($namespaces as $namespace) {
                foreach ($element->attributes($namespace) as $attributeName => $attribute) {
                    $localName = strtolower((string)$attributeName);
                    $value = (string)$attribute;
                    if (str_starts_with($localName, 'on') || stripos($value, 'javascript:') !== false) {
                        throw new InvalidArgumentException('Das SVG-Icon darf keine DOCTYPE-, Skript- oder Ereignis-Inhalte enthalten.');
                    }
                    if (preg_match('~^(https?:)?//~i', $value) === 1 || preg_match('~^\s*data:~i', $value) === 1) {
                        throw new InvalidArgumentException('Das SVG-Icon darf keine externen Referenzen enthalten.');
                    }
                    if ($localName === 'style' && self::hasExternalCssReference($value)) {
                        throw new InvalidArgumentException('Das SVG-Icon darf keine externen Referenzen enthalten.');
                    }
                }
            }
            foreach ($element->children() as $child) {
                $childName = strtolower($child->getName());
                if (in_array($childName, self::SVG_FORBIDDEN_ELEMENTS, true)) {
                    throw new InvalidArgumentException('Das SVG-Icon darf keine DOCTYPE-, Skript- oder Ereignis-Inhalte enthalten.');
                }
                if ($childName === 'style' && self::hasExternalCssReference((string)$child)) {
                    throw new InvalidArgumentException('Das SVG-Icon darf keine externen Referenzen enthalten.');
                }
                $walk($child);
            }
        };
        $walk($xml);

        return 'svg';
    }

    /** CSS-Text darf nur lokale Fragment-Referenzen (url(#…)) nutzen; url() mit externem/data:-Ziel und @import sind verboten. */
    private static function hasExternalCssReference(string $css): bool {
        if (preg_match('/@import/i', $css) === 1) {
            return true;
        }
        if (preg_match_all('/url\s*\(\s*([\'"]?)([^\'")]*)\1\s*\)/i', $css, $matches) !== false) {
            foreach ($matches[2] as $target) {
                $target = trim($target);
                if ($target === '' || $target[0] === '#') {
                    continue;
                }
                return true;
            }
        }
        return false;
    }

    private function folder(): ISimpleFolder {
        $appData = $this->appDataFactory->get(Application::APP_ID);
        try {
            return $appData->getFolder(self::FOLDER);
        } catch (NotFoundException) {
            return $appData->newFolder(self::FOLDER);
        }
    }

    private function assertSuite(string $suite): void {
        if (!in_array($suite, self::SUITES, true)) {
            throw new InvalidArgumentException('Unbekannte Suite für das App-Icon.');
        }
    }
}
