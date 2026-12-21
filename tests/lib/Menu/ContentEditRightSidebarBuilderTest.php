<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Menu;

use Ibexa\AdminUi\Menu\ContentEditRightSidebarBuilder;
use Ibexa\AdminUi\Menu\MenuItemFactory;
use Ibexa\AdminUi\Siteaccess\SiteaccessResolverInterface;
use Ibexa\Contracts\Core\Limitation\Target;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Language;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Core\Repository\Values\Content\Content;
use Ibexa\Core\Repository\Values\Content\Location as CoreLocation;
use Ibexa\Core\Repository\Values\Content\VersionInfo;
use Knp\Menu\MenuFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Ibexa\AdminUi\Menu\ContentEditRightSidebarBuilder
 */
final class ContentEditRightSidebarBuilderTest extends TestCase
{
    /**
     * @dataProvider provideDataForTestDeleteDraftChecksVersionRemoval
     *
     * @param Target\VersionRemoval[] $expectedTargets
     */
    public function testDeleteDraftChecksVersionRemoval(
        int $contentStatus,
        array $expectedTargets,
        bool $expectedEnabled
    ): void {
        $versionInfo = new VersionInfo([
            'versionNo' => 2,
            'status' => VersionInfo::STATUS_DRAFT,
            'contentInfo' => new ContentInfo([
                'id' => 42,
                'status' => $contentStatus,
                'published' => $contentStatus === ContentInfo::STATUS_PUBLISHED,
                'mainLocationId' => 2,
            ]),
        ]);
        $content = new Content(['versionInfo' => $versionInfo]);

        $versionRemoveCalls = [];
        $permissionResolver = $this->createMock(PermissionResolver::class);
        $permissionResolver
            ->method('canUser')
            ->willReturnCallback(
                static function (
                    string $module,
                    string $function,
                    $object,
                    array $targets = []
                ) use (&$versionRemoveCalls): bool {
                    if ($function !== 'versionremove') {
                        return true;
                    }

                    $versionRemoveCalls[] = [$object, $targets];

                    // A user with Owner: self limitation who created the draft, but doesn't own the Content
                    foreach ($targets as $target) {
                        if ($target instanceof Target\VersionRemoval) {
                            return true;
                        }
                    }

                    return false;
                }
            );

        $locationService = $this->createMock(LocationService::class);
        $builder = new ContentEditRightSidebarBuilder(
            new MenuItemFactory(new MenuFactory(), $permissionResolver, $locationService),
            $this->createMock(EventDispatcherInterface::class),
            $this->createMock(SiteaccessResolverInterface::class),
            $permissionResolver,
            $locationService,
            $this->createMock(TranslatorInterface::class)
        );

        $menu = $builder->createStructure([
            'location' => new CoreLocation(['id' => 2]),
            'content' => $content,
            'language' => new Language(['languageCode' => 'eng-GB']),
            'parent_location' => $this->createMock(Location::class),
        ]);

        self::assertEquals([[$versionInfo, $expectedTargets]], $versionRemoveCalls);

        $cancelItem = $menu->getChild(ContentEditRightSidebarBuilder::ITEM__CANCEL);
        self::assertNotNull($cancelItem);
        self::assertSame($expectedEnabled, $cancelItem->getAttribute('disabled') === null);
    }

    /**
     * @return iterable<string, array{int, Target\VersionRemoval[], bool}>
     */
    public static function provideDataForTestDeleteDraftChecksVersionRemoval(): iterable
    {
        yield 'draft of published Content' => [
            ContentInfo::STATUS_PUBLISHED,
            [new Target\VersionRemoval()],
            true,
        ];

        yield 'only draft of never published Content' => [
            ContentInfo::STATUS_DRAFT,
            [],
            false,
        ];
    }
}
