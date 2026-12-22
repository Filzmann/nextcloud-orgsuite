<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
use OCP\IURLGenerator;
use OCP\IUser;

/** Gemeinsame Sicht für Haupteinstieg, Quermenü und die schreibgeschützte Vorschau. */
final class SuiteNavigation
{
    public function __construct(
        private SuiteCatalogProvider $targets,
        private SuiteVisibility $visibility,
        private IURLGenerator $url,
        private ExternalLinkSettingsService $externalLinks,
        private SuiteLabelSettingsService $labels,
    )
    {
    }

    /** @return array<string,array{label:string,items:list<array<string,mixed>>}> */
    public function forUser(IUser $user, ?array $preview = null): array
    {
        $configuration = $this->externalLinks->configuration($this->targets->keysBySuite());
        $navigation = [];
        foreach (ProductFamilyReader::FAMILIES as $suite)
        {
            $label = match ($suite)
            {
                'flz' => $this->labels->flzNavigationLabel(),
                'br' => $this->labels->brNavigationLabel(),
                'ds' => $this->labels->dsNavigationLabel(),
            };
            $navigation[$suite] = [
                'label' => $label,
                'items' => $this->orderedItems($suite, $user, $configuration, $preview),
            ];
        }
        return $navigation;
    }

    /** @return list<array<string,mixed>> */
    private function orderedItems(string $suite, IUser $user, array $configuration, ?array $preview): array
    {
        $items = [];
        foreach ($this->visibility->visibleTargets($suite, $user, $preview) as $target)
        {
            $items['app:' . $target['app']] = [
                'app' => $target['app'],
                'label' => $target['label'],
                'href' => $preview === null ? $this->url->linkToRoute($target['route']) : '',
            ];
        }
        foreach ($configuration['links'] as $link)
        {
            if ($link['suite'] === $suite && $link['active'])
            {
                $items['external:' . $link['id']] = [
                    'app' => 'orgsuite-external-' . $link['id'],
                    'label' => $link['label'],
                    'href' => $link['url'],
                    'external' => true,
                    'openMode' => $link['openMode'],
                ];
            }
        }
        $ordered = [];
        foreach ($configuration['order'][$suite] as $key)
        {
            if (isset($items[$key]))
            {
                $ordered[] = $items[$key];
            }
        }
        return $ordered;
    }
}
