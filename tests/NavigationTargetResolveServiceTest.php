<?php

declare(strict_types=1);

namespace App\Navigating\Tests;

use App\Navigating\Service\Resolve\NavigationTargetResolveService;
use App\Navigating\Value\NavigationTarget;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;

final class NavigationTargetResolveServiceTest extends TestCase
{
    public function testUnknownTargetFallsBackToRoot(): void
    {
        $resolver = new NavigationTargetResolveService();

        $url = $resolver->resolveUrl(new NavigationTarget(
            type: 'unknown',
        ));

        self::assertSame('', $url);
    }

    public function testPathTargetNormalizesLeadingSlash(): void
    {
        $resolver = new NavigationTargetResolveService();

        $url = $resolver->resolveUrl(new NavigationTarget(
            type: 'path',
            path: 'payment/methods',
        ));

        self::assertSame('/payment/methods', $url);
    }

    public function testFromArrayAcceptsParametersAlias(): void
    {
        $target = NavigationTarget::fromArray([
            'type' => 'route',
            'route' => 'navigation.archive_id',
            'parameters' => [
                'id' => 123,
            ],
        ]);

        self::assertSame(['id' => 123], $target->params);
    }

    public function testUrlTargetRejectsExecutableSchemes(): void
    {
        $resolver = new NavigationTargetResolveService();
        self::assertSame('', $resolver->resolveUrl(new NavigationTarget(type: 'url', path: 'javascript:alert(1)')));
        self::assertSame('', $resolver->resolveUrl(new NavigationTarget(type: 'url', path: 'data:text/html,<script>alert(1)</script>')));
    }

    public function testUrlTargetAllowsSafeSchemesAndRelativeUrls(): void
    {
        $resolver = new NavigationTargetResolveService();
        self::assertSame('https://example.com/docs', $resolver->resolveUrl(new NavigationTarget(type: 'url', path: 'https://example.com/docs')));
        self::assertSame('mailto:help@example.com', $resolver->resolveUrl(new NavigationTarget(type: 'url', path: 'mailto:help@example.com')));
        self::assertSame('//cdn.example.com/app.js', $resolver->resolveUrl(new NavigationTarget(type: 'url', path: '//cdn.example.com/app.js')));
    }

    public function testPathAndRouteNormalizationTrimsPaddingAndDropsBlankRoutes(): void
    {
        $generated = '';
        $generator = new class($generated) implements UrlGeneratorInterface {
            public function __construct(private string &$generated)
            {
            }

            public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
            {
                $this->generated = $name;

                return '/generated';
            }

            public function setContext(RequestContext $context): void
            {
            }

            public function getContext(): RequestContext
            {
                return new RequestContext();
            }
        };
        $resolver = new NavigationTargetResolveService($generator);

        self::assertSame(
            '/payment/methods?tab=card',
            $resolver->resolveUrl(new NavigationTarget(type: 'path', path: ' payment/methods ', query: ['tab' => 'card'])),
        );
        self::assertSame('/', $resolver->resolveUrl(new NavigationTarget(type: 'path', path: '   ')));
        self::assertSame('', $resolver->resolveUrl(new NavigationTarget(type: 'route', route: '   ')));
        self::assertSame('/generated', $resolver->resolveUrl(new NavigationTarget(type: 'route', route: ' checkout ')));
        self::assertSame('checkout', $generated);
    }
}
