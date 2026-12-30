<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Component\Layout;

use Ibexa\Core\MaintenanceMode\MaintenanceModeState;
use Ibexa\Contracts\TwigComponents\ComponentInterface;
use Ibexa\Core\MaintenanceMode\MaintenanceModeFlag;
use Ibexa\Core\MaintenanceMode\MaintenanceModeServiceInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;
use Twig\Environment;

/**
 * Renders a back office notice while maintenance mode is active or scheduled.
 *
 * @internal
 */
final class MaintenanceModeBannerComponent implements ComponentInterface
{
    private const TEMPLATE = '@ibexadesign/ui/maintenance_mode_banner.html.twig';

    private MaintenanceModeServiceInterface $maintenanceModeService;

    private Environment $twig;

    private LoggerInterface $logger;

    public function __construct(
        MaintenanceModeServiceInterface $maintenanceModeService,
        Environment $twig,
        ?LoggerInterface $logger = null
    ) {
        $this->maintenanceModeService = $maintenanceModeService;
        $this->twig = $twig;
        $this->logger = $logger ?? new NullLogger();
    }

    public function render(array $parameters = []): string
    {
        try {
            $status = $this->maintenanceModeService->getStatus();
            $state = $status->getState();
            $flag = $status->getFlag();

            if ($flag === null || !in_array($state, [MaintenanceModeState::ACTIVE, MaintenanceModeState::SCHEDULED], true)) {
                return '';
            }

            return $this->twig->render(self::TEMPLATE, [
                'state' => $state,
                'targets' => $flag->getTargets(),
                'from' => $flag->getFrom(),
                'until' => $flag->getUntil(),
            ]);
        } catch (Throwable $e) {
            $this->logger->warning('Unable to render the maintenance mode banner: ' . $e->getMessage(), ['exception' => $e]);

            return '';
        }
    }
}
