<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Listener;

use OCA\OrgSuite\Service\DemoContentStateService;
use OCA\OrgSuite\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Zweck: Bildet das gemeinsame DemoContentStateChangedEvent (DC-01, z. B. über die
 * Gruppe 'Datenschutzbeauftragte' in der zentralen Steuerung ausgelöst) 1:1 auf den
 * app-eigenen Demo-Content-Status von orgsuite ab. OrgSuite besitzt als reine
 * Suite-Infrastruktur kein Demo-Pack mit fachlichen Demo-Daten; der Listener setzt
 * ausschließlich den eigenen AppConfig-Status und fasst niemals fremde App-Daten an.
 *
 * @template-implements IEventListener<DemoContentStateChangedEvent>
 */
final class DemoContentStateChangedListener implements IEventListener {
    public function __construct(private DemoContentStateService $demoContentState) {}

    public function handle(Event $event): void {
        if (!$event instanceof DemoContentStateChangedEvent) {
            return;
        }
        $this->demoContentState->setActive($event->isActive());
    }
}
