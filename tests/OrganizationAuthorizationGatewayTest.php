<?php

declare(strict_types=1);

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function warning(string $message, array $context = []): void;
        }
    }
}

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager {
            public function getEnabledApps(): array;
        }
    }
}

namespace OCP {
    if (!class_exists(Server::class)) {
        final class Server
        {
            /** @var array<string, object> */
            public static array $services = [];

            public static function get(string $class): object
            {
                if (!isset(self::$services[$class]))
                {
                    throw new \RuntimeException('Service unavailable.');
                }
                return self::$services[$class];
            }
        }
    }
}

namespace OCA\FlzOrganization\PublicApi\V1 {
    if (!class_exists(OrganizationAuthorizationService::class)) {
        final class OrganizationAuthorizationService
        {
            /** @var array<string, list<string>> */
            public static array $scopes = [];

            public function peerGroups(string $scope): array
            {
                return self::$scopes[$scope] ?? [];
            }
        }
    }
    if (!class_exists(AuthorizationChangeService::class)) {
        final class AuthorizationChangeService
        {
            public static bool $throwing = false;

            /** @return array{before: string, after: string} */
            public function grantPeerGroup(string $scope, string $groupId): array
            {
                if (self::$throwing)
                {
                    throw new \RuntimeException('Schreiben fehlgeschlagen.');
                }
                return ['before' => $scope . ':[]', 'after' => $scope . ':[' . $groupId . ']'];
            }

            /** @return array{before: string, after: string} */
            public function revokePeerGroup(string $scope, string $groupId): array
            {
                if (self::$throwing)
                {
                    throw new \RuntimeException('Schreiben fehlgeschlagen.');
                }
                return ['before' => $scope . ':[' . $groupId . ']', 'after' => $scope . ':[]'];
            }
        }
    }
}

namespace OCA\OrgSuite\Tests {
    require_once __DIR__ . '/bootstrap.php';
    require_once __DIR__ . '/Support/assertions.php';

    use OCA\FlzOrganization\PublicApi\V1\AuthorizationChangeService;
    use OCA\FlzOrganization\PublicApi\V1\OrganizationAuthorizationService;
    use OCA\OrgSuite\Service\OrganizationAuthorizationGateway;
    use OCP\App\IAppManager;
    use OCP\Server;
    use Psr\Log\LoggerInterface;

    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    final class GatewayLogger implements LoggerInterface
    {
        /** @var list<string> */
        public array $warnings = [];

        public function warning(string $message, array $context = []): void
        {
            $this->warnings[] = $message;
        }
    }

    final class GatewayApps implements IAppManager
    {
        public function __construct(private array $enabled) {}

        public function getEnabledApps(): array
        {
            return $this->enabled;
        }
    }

    $authClass = 'OCA\FlzOrganization\PublicApi\V1\OrganizationAuthorizationService';
    $changeClass = 'OCA\FlzOrganization\PublicApi\V1\AuthorizationChangeService';

    // peerGroups: App nicht aktiviert -> fail-closed leer, ohne Service-Aufruf.
    $logger = new GatewayLogger();
    $gateway = new OrganizationAuthorizationGateway(new GatewayApps([]), $logger);
    assertSameValue([], $gateway->peerGroups('suite.menu'), 'Ohne aktivierte App muss peerGroups leer liefern.');
    assertSameValue(0, count($logger->warnings), 'Ohne App darf nichts geloggt werden.');

    // peerGroups: happy path ueber den V1-Service.
    OrganizationAuthorizationService::$scopes = ['suite.menu' => ['BR', 'Leitung']];
    Server::$services = [$authClass => new OrganizationAuthorizationService()];
    $gateway = new OrganizationAuthorizationGateway(new GatewayApps(['flz_organization']), $logger);
    assertSameValue(['BR', 'Leitung'], $gateway->peerGroups('suite.menu'), 'peerGroups muss die Scope-Gruppen liefern.');

    // peerGroups: Service-Typ falsch -> leer.
    Server::$services = [$authClass => new \stdClass()];
    assertSameValue([], $gateway->peerGroups('suite.menu'), 'Falscher Service-Typ muss fail-closed leer liefern.');

    // peerGroups: Server::get wirft -> geloggt und leer.
    Server::$services = [];
    assertSameValue([], $gateway->peerGroups('suite.menu'), 'Throw aus Server::get muss fail-closed leer liefern.');
    assertSameValue(1, count($logger->warnings), 'Der Fehler muss geloggt werden.');

    // grant/revoke: App nicht aktiviert -> null.
    $gateway = new OrganizationAuthorizationGateway(new GatewayApps([]), $logger);
    assertSameValue(null, $gateway->grantPeerGroup('suite.menu', 'BR'), 'Ohne App darf grant null liefern.');
    assertSameValue(null, $gateway->revokePeerGroup('suite.menu', 'BR'), 'Ohne App darf revoke null liefern.');

    // grant/revoke: happy path dispatcht an den V1-Service.
    Server::$services = [$changeClass => new AuthorizationChangeService()];
    $gateway = new OrganizationAuthorizationGateway(new GatewayApps(['flz_organization']), $logger);
    $granted = $gateway->grantPeerGroup('suite.menu', 'BR');
    assertSameValue(['before' => 'suite.menu:[]', 'after' => 'suite.menu:[BR]'], $granted, 'grantPeerGroup muss before/after liefern.');
    $revoked = $gateway->revokePeerGroup('suite.menu', 'BR');
    assertSameValue(['before' => 'suite.menu:[BR]', 'after' => 'suite.menu:[]'], $revoked, 'revokePeerGroup muss before/after liefern.');

    // grant/revoke: Service-Typ falsch -> null.
    Server::$services = [$changeClass => new \stdClass()];
    assertSameValue(null, $gateway->grantPeerGroup('suite.menu', 'BR'), 'Falscher Service-Typ darf grant null liefern.');

    // grant/revoke: Throw aus dem Service -> geloggt und null.
    AuthorizationChangeService::$throwing = true;
    Server::$services = [$changeClass => new AuthorizationChangeService()];
    $before = count($logger->warnings);
    assertSameValue(null, $gateway->grantPeerGroup('suite.menu', 'BR'), 'Throw im Service muss fail-closed null liefern.');
    assertSameValue($before + 1, count($logger->warnings), 'Der Schreibfehler muss geloggt werden.');

    echo "OrganizationAuthorizationGatewayTest: OK\n";
}
