<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Security\Impersonation;

use Ibexa\Contracts\Core\Repository\Values\User\User;

/**
 * @internal
 */
interface ImpersonationPathResolverInterface
{
    /**
     * Returns the path that starts impersonating the user, or null when the current user may not impersonate them.
     */
    public function getImpersonationPath(User $user): ?string;

    /**
     * Returns the path that ends the current impersonation, or null when not impersonating.
     */
    public function getExitPath(): ?string;
}
