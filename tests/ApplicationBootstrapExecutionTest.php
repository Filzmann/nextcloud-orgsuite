<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    class App { public function __construct(string $appId, array $urlParams = []) {} }
}
namespace OCP\AppFramework\Bootstrap {
    interface IBootstrap {}
    interface IBootContext {}
    interface IRegistrationContext { public function registerEventListener(string $event, string $listener): void; public function registerCapability(string $capability): void; public function registerService(string $name, callable $factory): void; }
}
namespace OCP\AppFramework\Http\Events { class BeforeTemplateRenderedEvent {} }
namespace OCP\Navigation\Events { class LoadAdditionalEntriesEvent {} }

namespace {
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCA\OrgSuite\AppInfo\Application;
    use OCA\OrgSuite\Privacy\OrgSuiteProcessingMetadataProviderListener;
    use OCA\OrgSuite\Listener\DemoContentStateChangedListener;
    use OCA\OrgSuite\Listener\NavigationListener;
    use OCA\OrgSuite\Listener\SuiteAssetsListener;
    use OCA\OrgSuite\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\AppFramework\Bootstrap\IBootContext;
    use OCP\AppFramework\Bootstrap\IRegistrationContext;
    use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    $registration = new class implements IRegistrationContext {
        public array $listeners = [];
        public array $capabilities = [];
        public array $services = [];
        public function registerEventListener(string $event, string $listener): void { $this->listeners[] = [$event, $listener]; }
        public function registerCapability(string $capability): void { $this->capabilities[] = $capability; }
        public function registerService(string $name, callable $factory): void { $this->services[] = $name; }
    };
    $application = new Application();
    $application->register($registration);
    $application->boot(new class implements IBootContext {});

    if ($registration->listeners !== [
        [\OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent::class, \OCA\OrgSuite\Permission\PermissionProviderListener::class],
        [\OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent::class, \OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandlerListener::class],
        [RegisterProcessingMetadataProvidersEvent::class, OrgSuiteProcessingMetadataProviderListener::class],
        [LoadAdditionalEntriesEvent::class, NavigationListener::class],
        [BeforeTemplateRenderedEvent::class, SuiteAssetsListener::class],
        [DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class],
    ]) {
        throw new RuntimeException('OrgSuite-Bootstrap registriert nicht alle Listener.');
    }
    if ($registration->capabilities !== [\OCA\OrgSuite\Capability\SuiteMenuCapability::class]) {
        throw new RuntimeException('OrgSuite-Bootstrap registriert die SuiteMenuCapability nicht.');
    }
    if ($registration->services !== [\OCA\OrgSuite\Service\ProductFamilyReader::class]) {
        throw new RuntimeException('OrgSuite-Bootstrap registriert den ProductFamilyReader nicht.');
    }

    echo "OrgSuite application bootstrap execution test passed\n";
}
