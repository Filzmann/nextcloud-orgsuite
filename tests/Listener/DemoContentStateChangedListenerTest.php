<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class, false)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}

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

    use OCA\OrgSuite\Listener\DemoContentStateChangedListener;
    use OCA\OrgSuite\Service\DemoContentStateService;
    use OCA\OrgSuite\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;
    use OCP\IAppConfig;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueBool(string $appId, string $key, bool $default = false): bool { return $this->values[$appId][$key] ?? $default; }
        public function setValueBool(string $appId, string $key, bool $value): void { $this->values[$appId][$key] = $value; }
    };
    $service = new DemoContentStateService($config);
    $listener = new DemoContentStateChangedListener($service);

    $listener->handle(new DemoContentStateChangedEvent(true));
    assertSameValue(true, $service->isActive(), 'Der Listener muss setActive(true) 1:1 auf den app-eigenen Status durchreichen.');
    assertSameValue(true, $config->values['orgsuite']['demo_content_active'] ?? null, 'Der Listener muss den orgsuite-eigenen AppConfig-Status setzen.');

    $listener->handle(new DemoContentStateChangedEvent(false));
    assertSameValue(false, $service->isActive(), 'Der Listener muss setActive(false) 1:1 auf den app-eigenen Status durchreichen.');

    // Fremd-Events dürfen ignoriert werden und keine Statusänderung auslösen.
    $listener->handle(new class extends Event {});
    assertSameValue(false, $service->isActive(), 'Der Listener darf auf fremde Events nicht reagieren.');
    assertSameValue(false, $config->values['orgsuite']['demo_content_active'], 'Ein Fremd-Event darf den app-eigenen Status nicht verändern.');

    echo 'OrgSuite demo content state changed listener tests passed' . PHP_EOL;
}
