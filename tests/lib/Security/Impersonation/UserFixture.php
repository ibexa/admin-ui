<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Security\Impersonation;

use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\User\User as APIUser;
use Ibexa\Core\Repository\Values\Content\Content;
use Ibexa\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Core\Repository\Values\User\User;

final class UserFixture
{
    public const int IMPERSONATOR_ID = 14;

    public const int IMPERSONATED_ID = 42;

    public static function createImpersonator(): APIUser
    {
        return self::create(self::IMPERSONATOR_ID, 'admin');
    }

    public static function createImpersonated(): APIUser
    {
        return self::create(self::IMPERSONATED_ID, 'jane');
    }

    public static function createContent(int $id): Content
    {
        return new Content([
            'versionInfo' => new VersionInfo([
                'contentInfo' => new ContentInfo(['id' => $id]),
            ]),
        ]);
    }

    private static function create(
        int $id,
        string $login
    ): APIUser {
        return new User([
            'content' => self::createContent($id),
            'login' => $login,
        ]);
    }
}
