<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueBool(string $appId, string $key, bool $default = false): bool;
        public function setValueBool(string $appId, string $key, bool $value): void;
    }
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\OrgSuite\Service\DemoContentStateService;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public array $writes = [];
        public function getValueBool(string $appId, string $key, bool $default = false): bool { return $this->values[$appId][$key] ?? $default; }
        public function setValueBool(string $appId, string $key, bool $value): void { $this->writes[] = [$appId, $key, $value]; $this->values[$appId][$key] = $value; }
    };
    $service = new DemoContentStateService($config);

    assertSameValue(false, $service->isActive(), 'Ohne gesetzten Status muss der Demo-Content-Status inaktiv sein.');

    $service->setActive(true);
    assertSameValue(true, $service->isActive(), 'setActive(true) muss den app-eigenen Status aktiv setzen.');
    assertSameValue([['orgsuite', 'demo_content_active', true]], $config->writes, 'setActive(true) muss genau den orgsuite-eigenen Schlüssel demo_content_active schreiben.');

    $service->setActive(false);
    assertSameValue(false, $service->isActive(), 'setActive(false) muss den app-eigenen Status deaktivieren.');
    assertSameValue([['orgsuite', 'demo_content_active', true], ['orgsuite', 'demo_content_active', false]], $config->writes, 'setActive(false) muss genau den orgsuite-eigenen Schlüssel demo_content_active schreiben.');

    $foreign = new class implements IAppConfig {
        public array $writes = [];
        public function getValueBool(string $appId, string $key, bool $default = false): bool { return $default; }
        public function setValueBool(string $appId, string $key, bool $value): void { $this->writes[] = [$appId, $key, $value]; }
    };
    $foreignService = new DemoContentStateService($foreign);
    $foreignService->setActive(true);
    foreach ($foreign->writes as [$appId]) {
        assertSameValue('orgsuite', $appId, 'Der Status darf niemals in die AppConfig einer fremden App geschrieben werden.');
    }

    echo 'OrgSuite demo content state service tests passed' . PHP_EOL;
}
