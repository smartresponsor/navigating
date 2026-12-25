<?php

declare(strict_types=1);

namespace App\Navigating\Tests;

use App\Navigating\Service\Filter\NavigationVisibilityFilterService;
use App\Navigating\Service\Provide\NavigationRuntimeActivationProvideService;
use App\Navigating\ServiceInterface\Provide\NavigationRequestRoleProvideServiceInterface;
use App\Navigating\Value\NavigationShellGroup;
use App\Navigating\Value\NavigationShellItem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class NavigationAncestorCycleTest extends TestCase
{
    public function testCyclicAncestorsAreHiddenAndAnAcyclicChainStaysVisible(): void
    {
        $group = new NavigationShellGroup(
            key: 'shell',
            label: 'Shell',
            priority: 1,
            enabled: true,
            visible: true,
            visibleForRoles: [],
            visibleForScopes: [],
            visibleForEnvironments: [],
            location: 'shell.left.middle',
            items: [
                $this->item('a', 'b'),
                $this->item('b', 'a'),
                $this->item('self', 'self'),
                $this->item('root', null),
                $this->item('child', 'root'),
            ],
        );

        $roles = new class implements NavigationRequestRoleProvideServiceInterface {
            public function provideRoles(Request $request): array
            {
                return [];
            }
        };
        $filtered = (new NavigationVisibilityFilterService(
            roleProvider: $roles,
            runtimeActivationProvider: new NavigationRuntimeActivationProvideService(runtimeScope: 'shell'),
            navigationConfig: [],
        ))->filterShellGroups([$group], Request::create('/shell'));

        self::assertCount(1, $filtered);
        self::assertSame(['root', 'child'], array_map(
            static fn (NavigationShellItem $item): string => $item->key,
            $filtered[0]->items,
        ));
    }

    private function item(string $key, ?string $parentKey): NavigationShellItem
    {
        return new NavigationShellItem(
            key: $key,
            type: 'link',
            label: $key,
            priority: 1,
            enabled: true,
            visible: true,
            visibleForRoles: [],
            metadata: null === $parentKey ? [] : ['parent_key' => $parentKey],
            runtimeScope: 'shell',
        );
    }
}
