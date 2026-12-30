<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Component\Layout;

use Ibexa\Core\MaintenanceMode\MaintenanceModeState;
use DateTimeImmutable;
use Ibexa\AdminUi\Component\Layout\MaintenanceModeBannerComponent;
use Ibexa\Core\MaintenanceMode\MaintenanceModeFlag;
use Ibexa\Core\MaintenanceMode\MaintenanceModeServiceInterface;
use Ibexa\Core\MaintenanceMode\MaintenanceModeStatus;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Twig\Environment;

/**
 * @covers \Ibexa\AdminUi\Component\Layout\MaintenanceModeBannerComponent
 */
final class MaintenanceModeBannerComponentTest extends TestCase
{
    private const TEMPLATE = '@ibexadesign/ui/maintenance_mode_banner.html.twig';

    public function testRenderActiveStatus(): void
    {
        $from = new DateTimeImmutable('2026-12-01T10:00:00+00:00');
        $until = new DateTimeImmutable('2026-12-16T14:00:00+00:00');
        $flag = new MaintenanceModeFlag(['site_en', 'site_de'], $from, $until);

        $twig = $this->createMock(Environment::class);
        $twig
            ->expects(self::once())
            ->method('render')
            ->with(self::TEMPLATE, [
                'state' => MaintenanceModeState::ACTIVE,
                'targets' => ['site_en', 'site_de'],
                'from' => $from,
                'until' => $until,
            ])
            ->willReturn('<div>banner</div>');

        $component = new MaintenanceModeBannerComponent(
            $this->createServiceStub(new MaintenanceModeStatus($flag, MaintenanceModeState::ACTIVE)),
            $twig
        );

        self::assertSame('<div>banner</div>', $component->render());
    }

    public function testRenderScheduledStatusForAllSiteAccesses(): void
    {
        $from = new DateTimeImmutable('2026-12-20T10:00:00+00:00');
        $flag = new MaintenanceModeFlag(null, $from, null);

        $twig = $this->createMock(Environment::class);
        $twig
            ->expects(self::once())
            ->method('render')
            ->with(self::TEMPLATE, [
                'state' => MaintenanceModeState::SCHEDULED,
                'targets' => null,
                'from' => $from,
                'until' => null,
            ])
            ->willReturn('<div>scheduled</div>');

        $component = new MaintenanceModeBannerComponent(
            $this->createServiceStub(new MaintenanceModeStatus($flag, MaintenanceModeState::SCHEDULED)),
            $twig
        );

        self::assertSame('<div>scheduled</div>', $component->render());
    }

    /**
     * @dataProvider provideForInactiveStatuses
     */
    public function testRenderNothingWhenMaintenanceIsNeitherActiveNorScheduled(MaintenanceModeStatus $status): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects(self::never())->method('render');

        $component = new MaintenanceModeBannerComponent($this->createServiceStub($status), $twig);

        self::assertSame('', $component->render());
    }

    /**
     * @return iterable<string, array{MaintenanceModeStatus}>
     */
    public function provideForInactiveStatuses(): iterable
    {
        yield 'off' => [new MaintenanceModeStatus(null, MaintenanceModeState::INACTIVE)];

        yield 'expired' => [
            new MaintenanceModeStatus(
                new MaintenanceModeFlag(null, null, new DateTimeImmutable('2020-01-01T00:00:00+00:00')),
                MaintenanceModeState::EXPIRED
            ),
        ];
    }

    public function testRenderNothingAndLogWarningWhenReadingStatusFails(): void
    {
        $service = $this->createStub(MaintenanceModeServiceInterface::class);
        $service->method('getStatus')->willThrowException(new RuntimeException('Boom'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $twig = $this->createMock(Environment::class);
        $twig->expects(self::never())->method('render');

        $component = new MaintenanceModeBannerComponent($service, $twig, $logger);

        self::assertSame('', $component->render());
    }

    public function testRenderNothingWhenTemplateRenderingFails(): void
    {
        $flag = new MaintenanceModeFlag();

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willThrowException(new RuntimeException('Template error'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $component = new MaintenanceModeBannerComponent(
            $this->createServiceStub(new MaintenanceModeStatus($flag, MaintenanceModeState::ACTIVE)),
            $twig,
            $logger
        );

        self::assertSame('', $component->render());
    }

    private function createServiceStub(MaintenanceModeStatus $status): MaintenanceModeServiceInterface
    {
        $service = $this->createStub(MaintenanceModeServiceInterface::class);
        $service->method('getStatus')->willReturn($status);

        return $service;
    }
}
