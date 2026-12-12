<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCA\OrgSuite\Service\SuiteIconService;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\assertThrows;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $labels = new SuiteLabelSettingsService($config);
    $icons = new SuiteIconService($labels);

    // Ohne konfigurierte Bezeichnung bleibt das bisherige FLZ-Icon erhalten.
    assertSameValue(false, $labels->hasCustomFlzLabel(), 'Ohne gespeicherte Bezeichnung darf keine individuelle Marke angenommen werden.');
    assertSameValue('FLZ', $icons->lettersForSuite('flz'), 'Ohne Organisationsnamen muss FLZ als Fallback erscheinen.');
    assertSameValue('BR', $icons->lettersForSuite('br'), 'Ohne Gremien-Bezeichnung muss BR als Fallback erscheinen.');
    assertSameValue('DS', $icons->lettersForSuite('ds'), 'Ohne Datenschutz-Bezeichnung muss DS als Fallback erscheinen.');

    // Die BR-Suite ist für andere Gremien öffnenbar: eigene Bezeichnung liefert eigenes Monogramm.
    $labels->saveBrLabel('Personalrat ambulante dienste');
    assertSameValue('PAD', $icons->lettersForSuite('br'), 'Personalrat ambulante dienste muss PAD ergeben.');
    $labels->saveBrLabel('Betriebsrat');
    assertSameValue('B', $icons->lettersForSuite('br'), 'Betriebsrat muss B ergeben.');
    assertSameValue('AD', (static function () use ($labels): string {
        $labels->saveFlzLabel('Ambulante Dienste');
        return (new SuiteIconService($labels))->lettersForSuite('flz');
    })(), 'FLZ- und BR-Monogramm bleiben unabhängig voneinander.');
    $labels->saveBrLabel('###');
    assertSameValue('BR', $icons->lettersForSuite('br'), 'Eine BR-Bezeichnung ohne Buchstaben fällt auf BR zurück.');
    assertThrows(static fn() => $icons->lettersForSuite('andere'), InvalidArgumentException::class, 'Eine unbekannte Suite darf kein Icon liefern.');
    assertThrows(static fn() => $icons->svg('andere'), InvalidArgumentException::class, 'Eine unbekannte Suite darf kein SVG liefern.');

    // Die jeweilige Organisation liefert ihr Monogramm: ambulante dienste -> AD.
    $labels->saveFlzLabel('Ambulante Dienste');
    assertSameValue(true, $labels->hasCustomFlzLabel(), 'Eine gespeicherte Bezeichnung muss als individuelle Marke erkannt werden.');
    assertSameValue('AD', $icons->lettersForSuite('flz'), 'Ambulante Dienste muss AD als Icon-Monogramm ergeben.');
    assertSameValue('F', (static function () use ($config, $labels): string {
        $labels->saveFlzLabel('Filzmann');
        return (new SuiteIconService($labels))->lettersForSuite('flz');
    })(), 'Ein einzeliger Organisationsname ergibt einen Buchstaben.');

    $labels->saveFlzLabel('Alpha Beta Gamma Delta');
    assertSameValue('ABG', $icons->lettersForSuite('flz'), 'Das Icon-Monogramm bleibt auf drei Buchstaben begrenzt.');
    $labels->saveFlzLabel('###');
    assertSameValue('FLZ', $icons->lettersForSuite('flz'), 'Eine Bezeichnung ohne Buchstaben fällt auf FLZ zurück.');

    // SVG-Vertrag: gleicher Rahmen wie die bisherigen statischen Icons, Text statt gezeichneter Buchstaben.
    $labels->saveFlzLabel('Ambulante Dienste');
    $svg = $icons->svg('flz');
    foreach (['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" aria-hidden="true">', 'M4 5h24a3 3 0 0 1 3 3v16a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3Z', 'text-anchor="middle"', '>AD</text>'] as $needle) {
        if (!str_contains($svg, $needle)) {
            throw new RuntimeException("Das Icon-SVG enthält den Vertragsbestandteil nicht: {$needle}\n" . $svg);
        }
    }
    if (!str_contains($svg, 'font-size="11"')) throw new RuntimeException('Zwei Buchstaben müssen mit 11px gerendert werden.');
    $labels->saveFlzLabel('Filzmann');
    if (!str_contains($icons->svg('flz'), 'font-size="13"')) throw new RuntimeException('Ein Buchstabe muss mit 13px gerendert werden.');
    $labels->saveFlzLabel('Alpha Beta Gamma');
    if (!str_contains($icons->svg('flz'), 'font-size="9"')) throw new RuntimeException('Drei Buchstaben müssen mit 9px gerendert werden.');
    if (!str_contains($icons->svg('br'), '>BR</text>')) throw new RuntimeException('Das BR-Icon muss BR zeigen.');
    if (!str_contains($icons->svg('ds'), '>DS</text>')) throw new RuntimeException('Das DS-Icon muss DS zeigen.');

    echo "OrgSuite icon service tests passed\n";
}
