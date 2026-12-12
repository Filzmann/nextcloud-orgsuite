<?php

declare(strict_types=1);

namespace OCP\App {
    interface IAppManager { public function isEnabledForUser($appId, $user = null): bool; }
}
namespace OCP {
    interface IURLGenerator { public function imagePath(string $appName, string $file): string; public function linkToRoute(string $routeName, array $arguments = []): string; }
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    final class Util {
        public static array $scripts = [];
        public static array $styles = [];
        public static function addScript(string $appId, string $script): void { self::$scripts[] = [$appId, $script]; }
        public static function addStyle(string $appId, string $style): void { self::$styles[] = [$appId, $style]; }
    }
}
namespace OCP\Settings {
    interface ISettings { public function getForm(); public function getSection(): string; public function getPriority(): int; }
    interface IIconSection { public function getIcon(): string; public function getID(): string; public function getName(): string; public function getPriority(): int; }
}
namespace OCP\AppFramework\Http {
    class TemplateResponse {
        public function __construct(public string $appName, public string $templateName, public array $params = []) {}
    }
}
namespace OCA\OrgSuite\AppInfo { final class Application { public const APP_ID = 'orgsuite'; } }

namespace {
    use OCA\OrgSuite\Settings\Admin;
    use OCA\OrgSuite\Settings\AdminSection;
    use OCP\IURLGenerator;
    use OCP\Util;

    $url = new class implements IURLGenerator {
        public function imagePath(string $appName, string $file): string { return "$appName/$file"; }
        public function linkToRoute(string $routeName, array $arguments = []): string { return 'route:' . $routeName . (isset($arguments['suite']) ? '/' . $arguments['suite'] : ''); }
    };
    $adminUser = new class implements \OCP\IUser {};
    $adminSession = new class($adminUser) implements \OCP\IUserSession {
        public function __construct(private ?\OCP\IUser $user) {}
        public function getUser(): ?\OCP\IUser { return $this->user; }
    };
    $orgEnabled = new class implements \OCP\App\IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return $appId === 'flz_organization'; }
    };
    $form = (new Admin($orgEnabled, $adminSession, $url))->getForm();
    if ($form->appName !== 'orgsuite' || $form->templateName !== 'admin') {
        throw new RuntimeException('OrgSuite rendert nicht das eigene Admin-Template.');
    }
    if (Util::$scripts !== [['orgsuite', 'suite-label-admin'], ['orgsuite', 'suite-icon-admin'], ['orgsuite', 'suite-menu-admin'], ['orgsuite', 'external-links-admin']] || Util::$styles !== [['orgsuite', 'external-links-admin']]) {
        throw new RuntimeException('OrgSuite lädt die Adminassets nicht vollständig.');
    }
    if ((new Admin($orgEnabled, $adminSession, $url))->getSection() !== 'orgsuite' || (new Admin($orgEnabled, $adminSession, $url))->getPriority() !== 20) {
        throw new RuntimeException('OrgSuite-Adminsetting besitzt falsche Metadaten.');
    }

    $section = new AdminSection($url, new \OCA\OrgSuite\Tests\Support\FakeL10N());
    if ($section->getID() !== 'orgsuite' || $section->getName() !== 'Filzmann Hub' || $section->getPriority() !== 60 || $section->getIcon() !== 'route:orgsuite.icon.show/flz') {
        throw new RuntimeException('OrgSuite-Adminabschnitt besitzt falsche Metadaten.');
    }

    // Admin-Template: Link zur flz_organization-Verwaltung nur, wenn die App für den Admin aktiviert ist
    $orgDisabled = new class implements \OCP\App\IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return false; }
    };
    $adminForm = (new Admin($orgEnabled, $adminSession, $url))->getForm();
    if (($adminForm->params['organizationAdminUrl'] ?? null) !== 'route:flz_organization.admin.index') {
        throw new RuntimeException('Admin-Form muss den flz_organization-Adminlink liefern, wenn die App aktiviert ist.');
    }
    $adminFormDisabled = (new Admin($orgDisabled, $adminSession, $url))->getForm();
    if (!array_key_exists('organizationAdminUrl', $adminFormDisabled->params) || $adminFormDisabled->params['organizationAdminUrl'] !== null) {
        throw new RuntimeException('Admin-Form darf keinen flz_organization-Adminlink liefern, wenn die App deaktiviert ist.');
    }
    $loggedOutSession = new class implements \OCP\IUserSession {
        public function getUser(): ?\OCP\IUser { return null; }
    };
    $adminFormAnonymous = (new Admin($orgEnabled, $loggedOutSession, $url))->getForm();
    if (!array_key_exists('organizationAdminUrl', $adminFormAnonymous->params) || $adminFormAnonymous->params['organizationAdminUrl'] !== null) {
        throw new RuntimeException('Admin-Form darf anonyme Sitzungen nicht auf die Organisationsverwaltung verlinken.');
    }

    echo "OrgSuite admin settings execution test passed\n";
}
