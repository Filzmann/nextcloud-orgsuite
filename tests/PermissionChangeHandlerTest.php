<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function inGroup(IUser $user): bool;
            public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function isAdmin(string $uid): bool;
            public function getUserGroupIds(IUser $user): array;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function warning(string $message, array $context = []): void; }
    }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionProvider::class)) {
        interface PermissionProvider { public function descriptor(): PermissionProviderDescriptor; public function collect(): PermissionProviderResult; }
    }
    if (!class_exists(PermissionProviderDescriptor::class)) {
        final class PermissionProviderDescriptor { public function __construct(public string $appId, public string $name, public string $version, public array $capabilities) {} }
    }
    if (!class_exists(PermissionProviderResult::class)) {
        final class PermissionProviderResult { public function __construct(public array $rules, public bool $complete = true, public array $warnings = []) {} }
    }
    if (!class_exists(PermissionCondition::class)) {
        final class PermissionCondition {
            private function __construct(public string $operator, public ?string $groupId = null, public array $children = []) {}
            public static function group(string $id): self { return new self('group', $id); }
            public static function all(array $c): self { return new self('all', null, $c); }
            public static function any(array $c): self { return new self('any', null, $c); }
            public static function nextcloudAdmin(): self { return new self('nextcloud-admin'); }
        }
    }
    if (!class_exists(PermissionRule::class)) {
        final class PermissionRule {
            public function __construct(public string $type, public string $name, public string $detail, public string $permission, public string $label, public string $effect, public string $scope, public PermissionCondition $condition, public string $source, public string $confidence) {}
        }
    }
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
            public function handlers(): array { return $this->registered; }
        }
    }
}

namespace {
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandler;
    use OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandlerListener;
    use OCA\OrgSuite\Permission\PermissionProvider;
    use OCA\OrgSuite\Service\OrganizationAuthorizationGateway;
    use OCA\OrgSuite\Service\PreviewAccess;

    $mkUser = static fn(string $uid): \OCP\IUser => new class($uid) implements \OCP\IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
    };
    $groups = new class($mkUser) implements \OCP\IGroupManager {
        public function __construct(private $mkUser) {}
        public function get(string $gid): ?\OCP\IGroup {
            return in_array($gid, ['Datenschutzbeauftragte', 'Leitung'], true) ? new class($gid, $this->mkUser) implements \OCP\IGroup {
                public function __construct(private string $gid, private $mkUser) {}
                public function getGID(): string { return $this->gid; }
                public function inGroup(\OCP\IUser $user): bool { return $this->gid === 'Datenschutzbeauftragte' && $user->getUID() === 'dpo'; }
                public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array { return []; }
            } : null;
        }
        public function isAdmin(string $uid): bool { return $uid === 'admin'; }
        public function getUserGroupIds(\OCP\IUser $user): array { return $user->getUID() === 'lead' ? ['Leitung'] : ($user->getUID() === 'dpo' ? ['Datenschutzbeauftragte'] : []); }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public function warning(string $message, array $context = []): void {}
    };
    $l10n = new class implements \OCP\IL10N {
        public function t(string $text, array $parameters = []): string { return $text; }
    };
    // Gateway-Fake: zeichnet die Durchreichung auf, hält die Scopes kanonisch vor.
    $gateway = new class extends OrganizationAuthorizationGateway {
        /** @var list<array{0:string,1:string,2:bool}> */
        public array $calls = [];
        public bool $available = true;
        /** @var array<string,list<string>> */
        public array $scopes = [];
        public function __construct() {}
        public function peerGroups(string $scope): array { return $this->available ? ($this->scopes[$scope] ?? []) : []; }
        public function grantPeerGroup(string $scope, string $groupId): ?array { return $this->record($scope, $groupId, true); }
        public function revokePeerGroup(string $scope, string $groupId): ?array { return $this->record($scope, $groupId, false); }
        private function record(string $scope, string $groupId, bool $grant): ?array {
            if (!$this->available) return null;
            $this->calls[] = [$scope, $groupId, $grant];
            $current = $this->scopes[$scope] ?? [];
            $before = (string)json_encode(array_values($current), JSON_UNESCAPED_UNICODE);
            $this->scopes[$scope] = $grant
                ? array_values(array_unique([...$current, $groupId]))
                : array_values(array_diff($current, [$groupId]));
            $after = (string)json_encode(array_values($this->scopes[$scope]), JSON_UNESCAPED_UNICODE);
            return ['before' => $before, 'after' => $after];
        }
    };
    $access = new PreviewAccess($groups, $logger, $gateway);
    $handler = new OrgSuitePermissionChangeHandler($gateway);

    // Descriptor + Supports
    if ($handler->descriptor()->appId() !== 'orgsuite') throw new RuntimeException('Descriptor-App-ID');
    if ($handler->descriptor()->capabilities() !== ['right-change']) throw new RuntimeException('Descriptor-Capability');
    if (!$handler->supports('suite', 'Filzmann Hub', 'orgsuite')) throw new RuntimeException('supports eigene App');
    if ($handler->supports('suite', 'Filzmann Hub', 'flzurlaub')) throw new RuntimeException('supports fremde App abgelehnt');
    if (!$handler->supportsDetailed('suite', 'Filzmann Hub', 'suite_menu_all', 'orgsuite')) throw new RuntimeException('supportsDetailed suite_menu_all');
    if (!$handler->supportsDetailed('suite', 'Filzmann Hub', 'suite_preview', 'orgsuite')) throw new RuntimeException('supportsDetailed suite_preview');
    if ($handler->supportsDetailed('suite', 'Filzmann Hub', 'unbekannt', 'orgsuite')) throw new RuntimeException('unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try { $handler->{$method}('Filzmann Hub', 'orgsuite', 'Leitung'); throw new RuntimeException('Base ' . $method . ' muss DomainException werfen'); }
        catch (DomainException) {}
    }

    // grantDetailed reicht in den kanonischen org-Scope durch (suite.menu)
    $result = $handler->grantDetailed('suite', 'Filzmann Hub', 'suite_menu_all', 'orgsuite', 'Leitung');
    if ($result !== ['before' => '[]', 'after' => '["Leitung"]']) throw new RuntimeException('grantDetailed before/after: ' . json_encode($result));
    if ($gateway->calls !== [['suite.menu', 'Leitung', true]]) throw new RuntimeException('Durchreichung muss an Scope suite.menu gehen: ' . json_encode($gateway->calls));

    // Runtime: kanonischer Scope erlaubt Menüsicht ohne DPO/Admin
    if (!$access->canSeeAllApps(($mkUser)('lead'))) throw new RuntimeException('Scope muss canSeeAllApps erlauben');
    if ($access->canSeeAllApps(($mkUser)('nobody'))) throw new RuntimeException('Ohne Scope/DPO/Admin muss canSeeAllApps verweigert bleiben');

    // revokeDetailed reicht als revoke durch und entzieht das Recht wieder
    $result = $handler->revokeDetailed('suite', 'Filzmann Hub', 'suite_menu_all', 'orgsuite', 'Leitung');
    if ($result !== ['before' => '["Leitung"]', 'after' => '[]']) throw new RuntimeException('revokeDetailed before/after');
    if ($access->canSeeAllApps(($mkUser)('lead'))) throw new RuntimeException('Nach Revoke muss canSeeAllApps wieder verweigert sein');

    // suite_preview landet im Scope suite.preview
    $handler->grantDetailed('suite', 'Filzmann Hub', 'suite_preview', 'orgsuite', 'Leitung');
    if ($gateway->calls[2] !== ['suite.preview', 'Leitung', true]) throw new RuntimeException('suite_preview muss an Scope suite.preview gehen');
    if (!$access->canPreview(($mkUser)('lead'))) throw new RuntimeException('Scope muss canPreview erlauben');

    // Provider ohne V1-Schreibzugriff -> DomainException, kein stiller No-Op
    $gateway->available = false;
    try { $handler->grantDetailed('suite', 'Filzmann Hub', 'suite_menu_all', 'orgsuite', 'Leitung'); throw new RuntimeException('fehlender org-V1-Vertrag muss DomainException werfen'); }
    catch (DomainException) {}
    $gateway->available = true;

    // unbekannte Capability -> InvalidArgumentException ohne Durchreichung
    $callCount = count($gateway->calls);
    try { $handler->grantDetailed('suite', 'Filzmann Hub', 'unbekannt', 'orgsuite', 'Leitung'); throw new RuntimeException('unbekannte Capability muss werfen'); }
    catch (InvalidArgumentException) {}
    if (count($gateway->calls) !== $callCount) throw new RuntimeException('Bei unbekannter Capability darf nichts durchgereicht werden');

    // Provider: kanonische Scope-Gruppe erweitert die Zeilenbedingung alternativ
    $gateway->scopes['suite.preview'] = ['Leitung'];
    $provider = new PermissionProvider($access, $l10n, $gateway);
    foreach ($provider->collect()->rules as $rule) {
        if ($rule->permission === 'suite_preview') {
            $c = $rule->condition;
            $groupChildren = array_map(fn($x) => $x->groupId, array_filter($c->children ?? [], fn($x) => $x->operator === 'group'));
            if ($c->operator !== 'any' || !in_array('Leitung', $groupChildren, true)) {
                throw new RuntimeException('Provider muss Scope-Gruppe alternativ in die Preview-Bedingung aufnehmen');
            }
        }
    }

    // Listener registriert den Handler am Matrix-Event
    $event = new RegisterPermissionChangeHandlersEvent();
    (new OrgSuitePermissionChangeHandlerListener($handler))->handle($event);
    if (($event->handlers()['orgsuite'] ?? null) !== $handler) throw new RuntimeException('Listener-Registrierung fehlt');

    echo "OrgSuite permission change handler tests passed\n";
}
