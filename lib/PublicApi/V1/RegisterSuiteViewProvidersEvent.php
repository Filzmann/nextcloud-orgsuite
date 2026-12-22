<?php

declare(strict_types=1);

namespace OCA\OrgSuite\PublicApi\V1;

use OCP\EventDispatcher\Event;
use OCP\IUser;

/** Registriert reine, app-eigene Sichtprüfungen. Das Event enthält keine Kontodaten. */
final class RegisterSuiteViewProvidersEvent extends Event
{
    /** @var array<string,callable|null> */
    private array $providers = [];

    public function contractVersion(): string
    {
        return Contract::VERSION;
    }

    /**
     * @param callable(IUser,bool):array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} $provider
     */
    public function register(string $appId, callable $provider): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{1,63}$/D', $appId) !== 1)
        {
            return;
        }
        // Eine doppelte Registrierung bleibt auch bei einem dritten Versuch ungültig.
        $this->providers[$appId] = array_key_exists($appId, $this->providers) ? null : $provider;
    }

    public function provider(string $appId): ?callable
    {
        return $this->providers[$appId] ?? null;
    }

    public function hasRegistration(string $appId): bool
    {
        return array_key_exists($appId, $this->providers);
    }
}
