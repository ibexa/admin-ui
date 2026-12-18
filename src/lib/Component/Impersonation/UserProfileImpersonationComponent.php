<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Component\Impersonation;

use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Contracts\Core\Repository\Values\User\User;
use Ibexa\Contracts\TwigComponents\ComponentInterface;
use Twig\Environment;

final readonly class UserProfileImpersonationComponent implements ComponentInterface
{
    public function __construct(
        private Environment $twig,
        private ImpersonationPathResolverInterface $impersonationPathResolver,
    ) {}

    public function render(array $parameters = []): string
    {
        $user = $parameters['user'] ?? null;
        if (!$user instanceof User) {
            return '';
        }

        $impersonationPath = $this->impersonationPathResolver->getImpersonationPath($user);
        if ($impersonationPath === null) {
            return '';
        }

        return $this->twig->render('@ibexadesign/ui/impersonation/user_profile_block.html.twig', [
            'user' => $user,
            'impersonation_path' => $impersonationPath,
        ]);
    }
}
