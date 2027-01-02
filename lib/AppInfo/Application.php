<?php

declare(strict_types=1);

namespace OCA\OrgSuite\AppInfo;

use OC\CapabilitiesManager;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandlerListener;
use OCA\OrgSuite\Permission\PermissionProviderListener;
use OCA\OrgSuite\Capability\SuiteMenuCapability;
use OCA\OrgSuite\Listener\DemoContentStateChangedListener;
use OCA\OrgSuite\Privacy\OrgSuiteProcessingMetadataProviderListener;
use OCA\OrgSuite\Service\ProductFamilyReader;
use OCA\OrgSuite\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;

use OCA\OrgSuite\Listener\NavigationListener;
use OCA\OrgSuite\Listener\SuiteAssetsListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

/**
 * Zweck: Registriert die gemeinsamen FLZ- und BR-Einstiege im Nextcloud-Appmenue.
 * Zusammenspiel: Nextcloud -> NavigationListener und SuiteAssetsListener; Fachapps stellen nur optionale Menühosts bereit.
 */
final class Application extends App implements IBootstrap {
    public const APP_ID = 'orgsuite';

    public function __construct(array $urlParams = []) {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, PermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, OrgSuitePermissionChangeHandlerListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, OrgSuiteProcessingMetadataProviderListener::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, NavigationListener::class);
        $context->registerEventListener(BeforeTemplateRenderedEvent::class, SuiteAssetsListener::class);
        // DC-01: zentrale Demo-Content-Steuerung (z. B. Gruppe 'Datenschutzbeauftragte') auf den app-eigenen Status abbilden.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        $context->registerCapability(SuiteMenuCapability::class);
        // ProductFamily-V1: Menüziele werden aus den Capabilities der Apps gelesen.
        $context->registerService(ProductFamilyReader::class, static function ($c): ProductFamilyReader {
            try {
                $capabilities = $c->get(CapabilitiesManager::class);
            } catch (Throwable) {
                $capabilities = null;
            }
            return new ProductFamilyReader($capabilities);
        });
    }

    public function boot(IBootContext $context): void {
    }
}
