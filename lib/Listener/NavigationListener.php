<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Listener;

use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteLabelSettingsService;
use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
use OCP\App\IAppManager;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Zweck: Zeigt pro Fachbereich genau einen App-Einstieg und vermeidet Links auf vollstaendig deaktivierte Suiten.
 * Vertrag: Die Sichtbarkeit prueft nur die Nextcloud-Appfreigabe. Fachliche Berechtigungen bleiben bei den Zielapps.
 * @template-extends IEventListener<LoadAdditionalEntriesEvent>
 */
final class NavigationListener implements IEventListener {
    public function __construct(
        private IUserSession $userSession,
        private IAppManager $appManager,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private SuiteCatalogProvider $targets,
        private SuiteLabelSettingsService $labels,
        private SuiteMenuSettingsService $menu,
    ) {
    }

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalEntriesEvent) {
            return;
        }

        $user = $this->userSession->getUser();
        if ($user === null) {
            return;
        }

        if (!$this->menu->menuEnabled()) {
            return;
        }

        $this->addEntryWhenAvailable('flz', $this->labels->flzLabel(), 80, $user);
        $this->addEntryWhenAvailable('br', $this->labels->brLabel(), 81, $user);
        $this->addEntryWhenAvailable('ds', $this->labels->dsLabel(), 82, $user);
    }

    private function addEntryWhenAvailable(string $suite, string $name, int $order, IUser $user): void {
        if (!$this->hasEnabledTarget($suite, $user)) {
            return;
        }

        $this->navigation->add(fn(): array => [
            'id' => Application::APP_ID . '-' . $suite,
            'type' => INavigationManager::TYPE_APPS,
            'app' => Application::APP_ID,
            'href' => $this->url->linkToRoute(Application::APP_ID . '.entry.' . $suite),
            'icon' => $this->url->linkToRoute(Application::APP_ID . '.icon.show', ['suite' => $suite]),
            'name' => $name,
            'order' => $order,
        ]);
    }

    private function hasEnabledTarget(string $suite, IUser $user): bool {
        foreach ($this->targets->forSuite($suite) as $target) {
            if ($this->appManager->isEnabledForUser($target['app'], $user)) {
                return true;
            }
        }

        return false;
    }
}
