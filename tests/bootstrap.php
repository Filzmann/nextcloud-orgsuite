<?php

declare(strict_types=1);

$workspaceRoot = dirname(__DIR__, 2);
$appRoot = dirname(__DIR__);

// Kategorie-A-Bundle (flz_shared) zuerst registrieren, damit die Vendor-PSR-4-Präfixe
// vor dem app-lokalen Autoloader aufgelöst werden.
if (is_file($appRoot . '/vendor/flz-shared/php/vendor/autoload.php')) {
    require_once $appRoot . '/vendor/flz-shared/php/vendor/autoload.php';
}

spl_autoload_register(static function (string $class) use ($workspaceRoot, $appRoot): void {
    $prefixes = [
        'OCA\\OrgSuite\\Tests\\' => $appRoot . '/tests/',
        'OCA\\FlzDataProtection\\' => $appRoot . '/tests/stubs/FlzDataProtection/',
        'OCA\\OrgSuite\\' => $appRoot . '/lib/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $file = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
        return;
    }
});

require_once __DIR__ . '/Support/assertions.php';
require_once __DIR__ . '/Support/oc-stubs.php';
require_once __DIR__ . '/Support/ProductFamilyFixtures.php';
