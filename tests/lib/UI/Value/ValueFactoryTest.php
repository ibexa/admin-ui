<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\UI\Value;

use Ibexa\AdminUi\UI\Dataset\DatasetFactory;
use Ibexa\AdminUi\UI\Dataset\TranslationsDataset;
use Ibexa\AdminUi\UI\Service\PathService;
use Ibexa\AdminUi\UI\Value\ValueFactory;
use Ibexa\Contracts\Core\Limitation\Target;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LanguageService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\ObjectStateService;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\User\User;
use Ibexa\Core\MVC\Symfony\Locale\UserLanguagePreferenceProviderInterface;
use Ibexa\Core\Repository\LocationResolver\LocationResolver;
use Ibexa\Core\Repository\Values\Content\VersionInfo;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Ibexa\AdminUi\UI\Value\ValueFactory
 */
final class ValueFactoryTest extends TestCase
{
    /**
     * @dataProvider provideDataForTestCreateVersionInfoChecksVersionRemoval
     *
     * @param Target\VersionRemoval[] $expectedTargets
     */
    public function testCreateVersionInfoChecksVersionRemoval(
        int $contentStatus,
        array $expectedTargets,
        bool $expectedCanDelete
    ): void {
        $versionInfo = new VersionInfo([
            'versionNo' => 2,
            'status' => VersionInfo::STATUS_DRAFT,
            'creatorId' => 14,
            'contentInfo' => new ContentInfo([
                'id' => 42,
                'status' => $contentStatus,
            ]),
        ]);

        $permissionResolver = $this->createMock(PermissionResolver::class);
        $permissionResolver
            ->expects(self::once())
            ->method('canUser')
            ->with('content', 'versionremove', $versionInfo, $expectedTargets)
            ->willReturn($expectedCanDelete);

        $translationsDataset = $this->createMock(TranslationsDataset::class);
        $translationsDataset->method('getTranslations')->willReturn([]);
        $datasetFactory = $this->createMock(DatasetFactory::class);
        $datasetFactory->method('translations')->willReturn($translationsDataset);

        $userService = $this->createMock(UserService::class);
        $userService->method('loadUser')->willReturn($this->createMock(User::class));

        $valueFactory = new ValueFactory(
            $userService,
            $this->createMock(LanguageService::class),
            $this->createMock(LocationService::class),
            $this->createMock(ContentTypeService::class),
            $this->createMock(SearchService::class),
            $this->createMock(ObjectStateService::class),
            $permissionResolver,
            $this->createMock(PathService::class),
            $datasetFactory,
            $this->createMock(UserLanguagePreferenceProviderInterface::class),
            $this->createMock(LocationResolver::class)
        );

        self::assertSame($expectedCanDelete, $valueFactory->createVersionInfo($versionInfo)->canDelete());
    }

    /**
     * @return iterable<string, array{int, Target\VersionRemoval[], bool}>
     */
    public static function provideDataForTestCreateVersionInfoChecksVersionRemoval(): iterable
    {
        yield 'version of published Content' => [
            ContentInfo::STATUS_PUBLISHED,
            [new Target\VersionRemoval()],
            true,
        ];

        yield 'only version of never published Content' => [
            ContentInfo::STATUS_DRAFT,
            [],
            false,
        ];
    }
}
