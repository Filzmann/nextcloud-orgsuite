<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Listener;

use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteLabelSettingsService;
use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCA\OrgSuite\Service\SuiteVisibility;
use OCA\OrgSuite\Service\PreviewAccess;
use OCP\IL10N;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Zweck: Zeigt pro Fachbereich genau einen App-Einstieg und vermeidet Links auf vollstaendig deaktivierte Suiten.
 * Die Sichtbarkeit von Menüeinträgen verleiht keine Rechte in den Zielapps.
 * @template-extends IEventListener<LoadAdditionalEntriesEvent>
 */
final class NavigationListener implements IEventListener {
    public function __construct(
        private IUserSession $userSession,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private SuiteVisibility $visibility,
        private SuiteLabelSettingsService $labels,
        private SuiteMenuSettingsService $menu,
        private PreviewAccess $access,
        private IL10N $l10n,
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

        if ($this->access->canPreview($user))
        {
            $this->navigation->add(fn(): array => [
                'id' => 'orgsuite-preview',
                'type' => INavigationManager::TYPE_SETTINGS,
                'app' => Application::APP_ID,
                'href' => $this->url->linkToRoute('orgsuite.preview.index'),
                'icon' => $this->url->imagePath('core', 'actions/user.svg'),
                'name' => $this->l10n->t('Berechtigungsvorschau'),
                'order' => 75,
            ]);
        }

        if (!$this->menu->menuEnabled()) {
            return;
        }

        $this->addEntryWhenAvailable('flz', $this->labels->flzLabel(), 80, $user);
        $this->addEntryWhenAvailable('br', $this->labels->brLabel(), 81, $user);
        $this->addEntryWhenAvailable('ds', $this->labels->dsLabel(), 82, $user);
    }

    private function addEntryWhenAvailable(string $suite, string $name, int $order, IUser $user): void {
        if ($this->visibility->entryRoute($suite, $user) === null)
        {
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
}
