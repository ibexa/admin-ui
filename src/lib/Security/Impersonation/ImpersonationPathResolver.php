<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Security\Impersonation;

use Ibexa\Contracts\Core\Repository\Values\User\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;

/**
 * @internal
 *
 * @phpstan-type TSwitchUserConfiguration array{parameter: string, role: string, provider?: string|null}
 */
final readonly class ImpersonationPathResolver implements ImpersonationPathResolverInterface
{
    public function __construct(
        private Security $security,
        private RequestStack $requestStack,
        private ImpersonateUrlGenerator $impersonateUrlGenerator,
    ) {}

    public function getImpersonationPath(User $user): ?string
    {
        if ($this->security->getToken() instanceof SwitchUserToken) {
            return null;
        }

        $switchUserConfiguration = $this->getSwitchUserConfiguration();
        if ($switchUserConfiguration === null || !$this->security->isGranted($switchUserConfiguration['role'], $user)) {
            return null;
        }

        return $this->impersonateUrlGenerator->generateImpersonationPath($user->getLogin());
    }

    public function getExitPath(): ?string
    {
        $token = $this->security->getToken();
        if (!$token instanceof SwitchUserToken || $this->getSwitchUserConfiguration() === null) {
            return null;
        }

        return $this->impersonateUrlGenerator->generateExitPath($token->getOriginatedFromUri());
    }

    /**
     * @phpstan-return TSwitchUserConfiguration|null
     */
    private function getSwitchUserConfiguration(): ?array
    {
        $request = $this->requestStack->getMainRequest();
        if ($request === null) {
            return null;
        }

        /** @phpstan-var TSwitchUserConfiguration|null */
        return $this->security->getFirewallConfig($request)?->getSwitchUser();
    }
}
