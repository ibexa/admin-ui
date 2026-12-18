<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Component\Impersonation;

use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Contracts\TwigComponents\ComponentInterface;
use Ibexa\Core\MVC\Symfony\Security\UserInterface as IbexaUserInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Twig\Environment;

final readonly class ImpersonationBannerComponent implements ComponentInterface
{
    public function __construct(
        private Environment $twig,
        private TokenStorageInterface $tokenStorage,
        private ImpersonationPathResolverInterface $impersonationPathResolver,
    ) {}

    public function render(array $parameters = []): string
    {
        $token = $this->tokenStorage->getToken();
        if (!$token instanceof SwitchUserToken) {
            return '';
        }

        $impersonated = $token->getUser();
        $impersonator = $token->getOriginalToken()->getUser();
        $exitPath = $this->impersonationPathResolver->getExitPath();
        if (!$impersonated instanceof IbexaUserInterface || !$impersonator instanceof IbexaUserInterface || $exitPath === null) {
            return '';
        }

        return $this->twig->render('@ibexadesign/ui/impersonation/banner.html.twig', [
            'impersonated' => $impersonated->getAPIUser(),
            'impersonator' => $impersonator->getAPIUser(),
            'exit_path' => $exitPath,
        ]);
    }
}
