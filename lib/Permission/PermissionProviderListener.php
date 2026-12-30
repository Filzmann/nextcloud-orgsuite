<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<RegisterPermissionProvidersEvent> */
final class PermissionProviderListener implements IEventListener
{
    public function __construct(private PermissionProvider $provider)
    {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof RegisterPermissionProvidersEvent
            && $event::CONTRACT_VERSION === $this->provider->descriptor()->contractVersion())
        {
            $event->register($this->provider);
        }
    }
}
