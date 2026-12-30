<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OC\CapabilitiesManager;
use Throwable;

/**
 * Liest die ProductFamily-V1-Deklarationen aller aktivierten Apps aus den
 * oeffentlichen Capabilities und gruppiert die Menüziele pro Suite.
 *
 * Vertrag (Parent docs/architecture.md, „ProductFamily V1"): Jede App meldet
 * ['<appId>' => ['product_family' => ['family' => string, 'navigationLabel' => string,
 * 'order' => int, 'route' => string, 'menu' => bool]]]. Die Deklaration liegt
 * app-lokal in der App (lib/ProductFamily.php + ProductFamilyCapability); OrgSuite
 * liest sie nur aus und pflegt keine eigene App-Liste für Menüs.
 *
 * Nur menu=true-Ziele werden als Menüziele geliefert. Ungültige oder fremde
 * Einträge werden defensiv ignoriert (fail-closed); bekannte Familien: flz, br, ds.
 *
 * Versionshandshake (FR-02): Deklariert eine App im Payload ein 'version'-Feld,
 * muss diese Version in SUPPORTED_CONTRACT_VERSIONS liegen, sonst wird der Eintrag
 * verworfen (fail-closed: keine Rechte, keine Fallback-Daten). Ein fehlendes
 * version-Feld ist ein Legacy-V1-Eintrag (vor dem Handshake) und bleibt gültig.
 */
final class ProductFamilyReader {
    public const FAMILIES = [
        'flz',
        'br',
        'ds',
    ];

    /** Vom Consumer unterstützte ProductFamily-Vertragsversionen (Handshake). */
    public const SUPPORTED_CONTRACT_VERSIONS = [
        '1.0',
    ];

    public static function supportsContractVersion(string $version): bool {
        return in_array($version, self::SUPPORTED_CONTRACT_VERSIONS, true);
    }

    public function __construct(
        private ?CapabilitiesManager $capabilitiesManager = null,
    ) {}

    /**
     * @return array{flz: list<array{app:string,route:string,label:string,order:int}>, br: list<array{app:string,route:string,label:string,order:int}>, ds: list<array{app:string,route:string,label:string,order:int}>}
     */
    public function menuTargetsByFamily(): array
    {
        return $this->targetsByFamily(false);
    }

    /** Die Vorschau umfasst zusätzlich validierte Apps ohne eigenes Menüziel. */
    public function targetsByFamily(bool $includeNonMenu): array
    {
        $result = array_fill_keys(self::FAMILIES, []);
        try {
            $capabilities = $this->capabilitiesManager?->getCapabilities() ?? [];
        } catch (Throwable) {
            return $result;
        }
        if (!is_array($capabilities)) {
            return $result;
        }
        foreach ($capabilities as $appId => $payload) {
            if (!is_string($appId) || preg_match('/^[a-z][a-z0-9_]{1,63}$/D', $appId) !== 1 || !is_array($payload))
            {
                continue;
            }
            $family = $payload['product_family'] ?? null;
            if (!is_array($family) || !is_bool($family['menu'] ?? null) || (!$includeNonMenu && !$family['menu']))
            {
                continue;
            }
            $suite = $family['family'] ?? null;
            $label = $family['navigationLabel'] ?? null;
            $route = $family['route'] ?? null;
            $order = $family['order'] ?? null;
            $version = $family['version'] ?? null;
            if ($version !== null && (!is_string($version) || !self::supportsContractVersion($version))) {
                // Deklarierte, nicht unterstützte Vertragsversion: fail-closed verwerfen.
                continue;
            }
            $labelLength = is_string($label) ? preg_match_all('/./us', $label) : false;
            if (!is_string($suite) || !in_array($suite, self::FAMILIES, true)
                || !is_string($label) || $label === '' || $labelLength === false || $labelLength > 80
                || !is_string($route) || preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+){2}$/', $route) !== 1
                || !str_starts_with($route, $appId . '.') || !is_int($order) || $order < 0
            ) {
                continue;
            }
            $target = [
                'app' => $appId,
                'route' => $route,
                'label' => $label,
                'order' => $order,
            ];
            if ($includeNonMenu)
            {
                $target['menu'] = $family['menu'];
            }
            $result[$suite][] = $target;
        }
        foreach ($result as $suite => $targets) {
            usort($result[$suite], static fn(array $left, array $right): int => [$left['order'], $left['app']] <=> [$right['order'], $right['app']]);
        }
        return $result;
    }
}
