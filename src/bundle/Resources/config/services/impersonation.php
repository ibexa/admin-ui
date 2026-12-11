<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

use Ibexa\AdminUi\Component\Impersonation\ImpersonationBannerComponent;
use Ibexa\AdminUi\Component\Impersonation\UserProfileImpersonationComponent;
use Ibexa\AdminUi\Menu\Listener\ImpersonationMenuSubscriber;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolver;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services
        ->defaults()
        ->autowire()
        ->autoconfigure()
        ->private();

    $services->set(ImpersonationPathResolver::class)
        ->arg('$impersonateUrlGenerator', service('security.impersonate_url_generator'));

    $services->alias(ImpersonationPathResolverInterface::class, ImpersonationPathResolver::class);

    $services->set(ImpersonationMenuSubscriber::class);

    $services->set(ImpersonationBannerComponent::class)
        ->autoconfigure(false)
        ->tag('ibexa.twig.component', ['group' => 'admin-ui-layout-content-after']);

    $services->set(UserProfileImpersonationComponent::class)
        ->autoconfigure(false)
        ->tag('ibexa.twig.component', ['group' => 'admin-ui-user-profile-blocks', 'priority' => 10]);
};
