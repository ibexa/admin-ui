<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Component\Layout;

use DateTimeImmutable;
use Ibexa\AdminUi\Component\Layout\MaintenanceModeBannerComponent;
use Ibexa\Bundle\Core\DependencyInjection\Configuration\ChainConfigResolver;
use Ibexa\Contracts\Core\Test\IbexaKernelTestCase;
use Ibexa\Core\MaintenanceMode\MaintenanceModeFlag;
use Ibexa\Core\MaintenanceMode\MaintenanceModeServiceInterface;
use Ibexa\Core\MaintenanceMode\MaintenanceModeStatus;
use Ibexa\Core\MVC\Symfony\Configuration\VersatileScopeInterface;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Twig\Environment;

/**
 * Renders the banner with the real Twig environment and the real template.
 *
 * @covers \Ibexa\AdminUi\Component\Layout\MaintenanceModeBannerComponent
 */
final class MaintenanceModeBannerComponentTest extends IbexaKernelTestCase
{
    private Environment $twig;

    protected function setUp(): void
    {
        self::bootKernel();

        // Resolves "@ibexadesign" to the admin design configured for the admin SiteAccess group.
        $configResolver = self::getContainer()->get('ibexa.config.resolver');
        self::assertInstanceOf(ChainConfigResolver::class, $configResolver);
        foreach ($configResolver->getAllResolvers() as $resolver) {
            if ($resolver instanceof VersatileScopeInterface) {
                $resolver->setDefaultScope('admin');
            }
        }

        $this->twig = self::getServiceByClassName(Environment::class);
    }

    /**
     * @dataProvider provideForStatuses
     *
     * @param string[] $expectedTexts
     */
    public function testRenderBanner(
        MaintenanceModeStatus $status,
        array $expectedTexts
    ): void {
        $service = $this->createStub(MaintenanceModeServiceInterface::class);
        $service->method('getStatus')->willReturn($status);

        // A template error must fail the test instead of resulting in an empty banner.
        $logger = new class() extends AbstractLogger {
            /**
             * @param array<string, mixed> $context
             */
            public function log(
                $level,
                $message,
                array $context = []
            ): void {
                throw new RuntimeException((string)$message, 0, $context['exception'] ?? null);
            }
        };

        $html = (new MaintenanceModeBannerComponent($service, $this->twig, $logger))->render();

        self::assertStringContainsString('ibexa-maintenance-mode-banner', $html);
        foreach ($expectedTexts as $expectedText) {
            self::assertStringContainsString($expectedText, $html);
        }
    }

    /**
     * @return iterable<string, array{MaintenanceModeStatus, string[]}>
     */
    public function provideForStatuses(): iterable
    {
        yield 'active for all SiteAccesses' => [
            new MaintenanceModeStatus(new MaintenanceModeFlag(), MaintenanceModeFlag::STATE_ACTIVE),
            ['Maintenance mode is active on: all SiteAccesses'],
        ];

        yield 'active for named targets with an end date' => [
            new MaintenanceModeStatus(
                new MaintenanceModeFlag(['site_en', 'site_de'], null, new DateTimeImmutable('2026-12-16T14:00:00+00:00')),
                MaintenanceModeFlag::STATE_ACTIVE
            ),
            ['Maintenance mode is active on: site_en, site_de', '(until ', '2026'],
        ];

        yield 'scheduled with a start date' => [
            new MaintenanceModeStatus(
                new MaintenanceModeFlag([], new DateTimeImmutable('2026-12-20T10:00:00+00:00'), null),
                MaintenanceModeFlag::STATE_SCHEDULED
            ),
            ['Maintenance mode is scheduled for: all SiteAccesses', '(from ', '2026'],
        ];
    }
}
