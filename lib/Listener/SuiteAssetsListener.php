<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Listener;

use OCA\OrgSuite\Service\SuiteNavigation;
use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserSession;
use OCP\Util;

/**
 * Lädt das gemeinsame Quermenü und liefert ausschließlich aktivierte Ziele aus.
 * @template-implements IEventListener<BeforeTemplateRenderedEvent>
 */
final class SuiteAssetsListener implements IEventListener {
    public function __construct(
        private IUserSession $userSession,
        private SuiteNavigation $navigation,
        private IInitialState $initialState,
        private SuiteMenuSettingsService $menu,
    ) {
    }

    public function handle(Event $event): void {
        if (!$event instanceof BeforeTemplateRenderedEvent) {
            return;
        }

        if (!$this->menu->menuEnabled()) {
            return;
        }

        $user = $this->userSession->getUser();
        $this->initialState->provideInitialState(
            'suite-navigation',
            $user === null ? [] : $this->navigation->forUser($user),
        );
        Util::addScript('orgsuite', 'suite-navigation');
        Util::addStyle('orgsuite', 'suite-navigation');
    }
}
