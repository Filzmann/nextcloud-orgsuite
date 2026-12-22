<?php

declare(strict_types=1);

namespace OCP {
    interface IRequest {}
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; }
}

namespace OCP\App {
    interface IAppManager { public function isEnabledForUser($appId, $user = null); }
}

namespace OCP\AppFramework {
    class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
}

namespace OCP\AppFramework\Http {
    class Response {}
    class RedirectResponse extends Response {
        public function __construct(public string $redirectURL) {}
    }
    class NotFoundResponse extends Response {}
}

namespace OCP\AppFramework\Http\Attribute {
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoAdminRequired {}
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoCSRFRequired {}
}

namespace OCA\OrgSuite\AppInfo {
    final class Application { public const APP_ID = 'orgsuite'; }
}

namespace {
    use OCA\OrgSuite\Tests\Support\NavigationFixture;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Controller\EntryController;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCP\App\IAppManager;
    use OCP\AppFramework\Http\Attribute\NoAdminRequired;
    use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
    use OCP\AppFramework\Http\NotFoundResponse;
    use OCP\AppFramework\Http\RedirectResponse;
    use OCP\IRequest;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;

    $user = new class implements IUser
    {
        public function getUID(): string
        {
            return 'ordinary';
        }
    };
    $request = new class implements IRequest {};
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName; }
    };
    $session = new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $enabledApps = ['flzplaner', 'brtop'];
    $apps = new class($enabledApps) implements IAppManager {
        public function __construct(private array $enabledApps) {}
        public function isEnabledForUser($appId, $user = null): bool { return in_array($appId, $this->enabledApps, true); }
    };

    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    $controller = new EntryController($request, $session, $url, NavigationFixture::visibility($catalog, $apps));
    $flz = $controller->flz();
    if (!$flz instanceof RedirectResponse || $flz->redirectURL !== '/route/flzplaner.page.index') {
        throw new RuntimeException('FLZ muss auf die erste aktivierte Fachapp weiterleiten.');
    }
    $br = $controller->br();
    if (!$br instanceof RedirectResponse || $br->redirectURL !== '/route/brtop.page.index') {
        throw new RuntimeException('BR muss auf die erste aktivierte Fachapp weiterleiten.');
    }

    $dsApps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return in_array($appId, ['flz_data_protection'], true); }
    };
    $ds = (new EntryController($request, $session, $url, NavigationFixture::visibility($catalog, $dsApps)))->ds();
    if (!$ds instanceof RedirectResponse || $ds->redirectURL !== '/route/flz_data_protection.page.index') {
        throw new RuntimeException('DS muss auf die erste aktivierte Datenschutz-App weiterleiten.');
    }

    $noApps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return false; }
    };
    if (!(new EntryController($request, $session, $url, NavigationFixture::visibility($catalog, $noApps)))->flz() instanceof NotFoundResponse) {
        throw new RuntimeException('Eine vollstaendig deaktivierte Suite muss abgewiesen werden.');
    }
    if (!(new EntryController($request, $session, $url, NavigationFixture::visibility($catalog, $noApps)))->ds() instanceof NotFoundResponse) {
        throw new RuntimeException('Eine vollstaendig deaktivierte DS-Suite muss abgewiesen werden.');
    }
    $loggedOut = new class implements IUserSession { public function getUser(): ?IUser { return null; } };
    if (!(new EntryController($request, $loggedOut, $url, NavigationFixture::visibility($catalog, $apps)))->br() instanceof NotFoundResponse) {
        throw new RuntimeException('Ein anonymer Suite-Einstieg muss abgewiesen werden.');
    }

    $recruitmentApps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return $appId === 'flzrecruitment'; }
    };
    $recruitment = (new EntryController($request, $session, $url, NavigationFixture::visibility($catalog, $recruitmentApps)))->flz();
    if (!$recruitment instanceof RedirectResponse || $recruitment->redirectURL !== '/route/flzrecruitment.page.index') {
        throw new RuntimeException('Filzmann Recruitment ist kein katalogisiertes Suite-Ziel.');
    }

    $missingCatalog = new SuiteCatalogProvider(new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader([]), new \OCA\OrgSuite\Tests\Support\FakeL10N()));
    if (!(new EntryController($request, $session, $url, NavigationFixture::visibility($missingCatalog, $recruitmentApps)))->flz() instanceof NotFoundResponse) {
        throw new RuntimeException('Fehlender Katalogprovider darf kein unsicheres Fallbackziel erzeugen.');
    }

    foreach (['flz', 'br', 'ds'] as $methodName) {
        $method = new ReflectionMethod(EntryController::class, $methodName);
        if ($method->getAttributes(NoAdminRequired::class) === [] || $method->getAttributes(NoCSRFRequired::class) === []) {
            throw new RuntimeException("Suite-Einstieg {$methodName} braucht die erwarteten Leseattribute.");
        }
    }

    echo "OrgSuite entry controller tests passed\n";
}
