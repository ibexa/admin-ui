<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Service\MetaFieldType;

use Ibexa\AdminUi\Config\AdminUiForms\ContentTypeFieldTypesResolverInterface;
use Ibexa\AdminUi\ContentType\MainLanguageResolver;
use Ibexa\AdminUi\Service\MetaFieldType\MetaFieldDefinitionService;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\FieldType;
use Ibexa\Contracts\Core\Repository\FieldTypeService;
use Ibexa\Contracts\Core\Repository\LanguageService;
use Ibexa\Contracts\Core\Repository\Values\Content\Language;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinitionCreateStruct;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Base\Exceptions\NotFound\FieldTypeNotFoundException;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\Helper\FieldsGroups\FieldsGroupsList;
use Ibexa\Core\MVC\Symfony\Locale\LocaleConverterInterface;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Ibexa\Tests\AdminUi\Service\MetaFieldType\Stub\ContentTypeDraftStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class MetaFieldDefinitionServiceTest extends TestCase
{
    private const SINGULAR_FIELD_TYPE_IDENTIFIER = 'ibexa_seo';

    private const NON_SINGULAR_FIELD_TYPE_IDENTIFIER = 'eztext';

    private const MISSING_FIELD_TYPE_IDENTIFIER = 'ibexa_missing';

    private const DEFAULT_FIELD_GROUP = 'content';

    private const OTHER_FIELD_GROUP = 'other-group';

    private ContentTypeService & MockObject $contentTypeService;

    private FieldTypeService & MockObject $fieldTypeService;

    private ContentTypeFieldTypesResolverInterface & Stub $contentTypeFieldTypesResolver;

    private FieldsGroupsList & Stub $fieldsGroupsList;

    private LanguageService & Stub $languageService;

    private ConfigResolverInterface & Stub $configResolver;

    private MetaFieldDefinitionService $metaFieldDefinitionService;

    protected function setUp(): void
    {
        $this->contentTypeService = $this->createMock(ContentTypeService::class);
        $this->fieldTypeService = $this->createMock(FieldTypeService::class);
        $this->contentTypeFieldTypesResolver = self::createStub(ContentTypeFieldTypesResolverInterface::class);
        $this->fieldsGroupsList = self::createStub(FieldsGroupsList::class);
        $this->languageService = self::createStub(LanguageService::class);
        $this->configResolver = self::createStub(ConfigResolverInterface::class);

        $this->configResolver
            ->method('hasParameter')
            ->willReturn(false);

        $this->fieldsGroupsList
            ->method('getDefaultGroup')
            ->willReturn(self::DEFAULT_FIELD_GROUP);

        $this->languageService
            ->method('getConfiguredLanguageCodes')
            ->willReturn(['eng-GB']);
        $this->languageService
            ->method('loadLanguageListByCode')
            ->willReturn(['eng-GB' => new Language(['languageCode' => 'eng-GB'])]);

        $this->contentTypeService
            ->method('newFieldDefinitionCreateStruct')
            ->willReturnCallback(
                static fn (string $identifier, string $fieldTypeIdentifier): FieldDefinitionCreateStruct => new FieldDefinitionCreateStruct([
                    'identifier' => $identifier,
                    'fieldTypeIdentifier' => $fieldTypeIdentifier,
                ])
            );

        $this->metaFieldDefinitionService = $this->createMetaFieldDefinitionService(
            $this->configResolver,
            $this->languageService
        );
    }

    #[DataProvider('provideFieldGroupsForExistenceCheck')]
    public function testMetaFieldDefinitionExists(
        string $fieldTypeIdentifier,
        string $existingFieldGroup,
        ?string $queryFieldGroup,
        bool $expectedResult
    ): void {
        $contentType = $this->createContentTypeDraft([
            $this->createFieldDefinition($fieldTypeIdentifier, $existingFieldGroup),
        ]);

        self::assertSame(
            $expectedResult,
            $this->metaFieldDefinitionService->metaFieldDefinitionExists(
                $fieldTypeIdentifier,
                $queryFieldGroup,
                $contentType
            )
        );
    }

    /**
     * @return iterable<string, array{string, string, ?string, bool}>
     */
    public static function provideFieldGroupsForExistenceCheck(): iterable
    {
        yield 'singular field ignores field group' => [
            self::SINGULAR_FIELD_TYPE_IDENTIFIER,
            self::OTHER_FIELD_GROUP,
            null,
            true,
        ];

        yield 'non-singular field in different group is not found' => [
            self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER,
            self::OTHER_FIELD_GROUP,
            self::DEFAULT_FIELD_GROUP,
            false,
        ];

        yield 'non-singular field in matching group is found' => [
            self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER,
            self::OTHER_FIELD_GROUP,
            self::OTHER_FIELD_GROUP,
            true,
        ];
    }

    public function testAddMetaFieldDefinitionsDoesNotDuplicateSingularFieldAlreadyPresentInDifferentGroup(): void
    {
        $contentType = $this->createContentTypeDraft([
            $this->createFieldDefinition(self::SINGULAR_FIELD_TYPE_IDENTIFIER, self::OTHER_FIELD_GROUP),
        ]);

        $this->contentTypeFieldTypesResolver
            ->method('getMetaFieldTypes')
            ->willReturn([
                self::SINGULAR_FIELD_TYPE_IDENTIFIER => ['meta' => true, 'position' => 1],
            ]);

        $this->fieldTypeService
            ->expects($this->once())
            ->method('getFieldType')
            ->with(self::SINGULAR_FIELD_TYPE_IDENTIFIER)
            ->willReturn($this->createFieldType(true));

        $this->contentTypeService
            ->expects($this->never())
            ->method('addFieldDefinition');

        $this->metaFieldDefinitionService->addMetaFieldDefinitions($contentType);
    }

    #[DataProvider('provideFieldTypeNotFoundExceptions')]
    public function testAddMetaFieldDefinitionsSkipsMetaFieldTypeWhenFieldTypeIsNotFound(
        \Throwable $notFoundException
    ): void {
        $contentType = $this->createContentTypeDraft([]);

        $this->contentTypeFieldTypesResolver
            ->method('getMetaFieldTypes')
            ->willReturn([
                self::MISSING_FIELD_TYPE_IDENTIFIER => ['meta' => true, 'position' => 1],
                self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER => ['meta' => true, 'position' => 2],
            ]);

        $this->fieldTypeService
            ->expects($this->exactly(2))
            ->method('getFieldType')
            ->with(self::logicalOr(self::MISSING_FIELD_TYPE_IDENTIFIER, self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER))
            ->willReturnCallback(
                function (string $fieldTypeIdentifier) use ($notFoundException): FieldType {
                    if ($fieldTypeIdentifier === self::MISSING_FIELD_TYPE_IDENTIFIER) {
                        throw $notFoundException;
                    }

                    return $this->createFieldType(false);
                }
            );

        $this->contentTypeService
            ->expects($this->once())
            ->method('addFieldDefinition')
            ->with(
                $contentType,
                self::callback(
                    static fn (FieldDefinitionCreateStruct $struct): bool => $struct->fieldTypeIdentifier === self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER
                )
            );

        $this->metaFieldDefinitionService->addMetaFieldDefinitions($contentType);
    }

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function provideFieldTypeNotFoundExceptions(): iterable
    {
        yield 'repository NotFoundException' => [
            new NotFoundException('FieldType', self::MISSING_FIELD_TYPE_IDENTIFIER),
        ];

        yield 'FieldTypeNotFoundException' => [
            new FieldTypeNotFoundException(self::MISSING_FIELD_TYPE_IDENTIFIER),
        ];
    }

    /**
     * @param array<array{string, string}> $existingFieldDefinitions
     */
    #[DataProvider('provideNonDuplicateAdditionScenarios')]
    public function testAddMetaFieldDefinitionsAddsFieldWhenNotAlreadyPresentInMatchingGroup(
        array $existingFieldDefinitions,
        string $fieldTypeIdentifier,
        bool $isSingular
    ): void {
        $contentType = $this->createContentTypeDraft(array_map(
            fn (array $fieldDefinition): FieldDefinition => $this->createFieldDefinition(...$fieldDefinition),
            $existingFieldDefinitions
        ));

        $this->contentTypeFieldTypesResolver
            ->method('getMetaFieldTypes')
            ->willReturn([
                $fieldTypeIdentifier => ['meta' => true, 'position' => 1],
            ]);

        $this->fieldTypeService
            ->expects($this->once())
            ->method('getFieldType')
            ->with($fieldTypeIdentifier)
            ->willReturn($this->createFieldType($isSingular));

        $this->contentTypeService
            ->expects($this->once())
            ->method('addFieldDefinition')
            ->with(
                $contentType,
                self::callback(
                    static fn (FieldDefinitionCreateStruct $struct): bool => $struct->fieldTypeIdentifier === $fieldTypeIdentifier
                )
            );

        $this->metaFieldDefinitionService->addMetaFieldDefinitions($contentType);
    }

    /**
     * @return iterable<string, array{array<array{string, string}>, string, bool}>
     */
    public static function provideNonDuplicateAdditionScenarios(): iterable
    {
        yield 'non-singular field present only in different group is still added' => [
            [[self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER, self::OTHER_FIELD_GROUP]],
            self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER,
            false,
        ];

        yield 'singular field not yet present is added' => [
            [],
            self::SINGULAR_FIELD_TYPE_IDENTIFIER,
            true,
        ];
    }

    public function testAddMetaFieldDefinitionsUsesFirstConfiguredLanguageThatExists(): void
    {
        $languageService = self::createStub(LanguageService::class);
        $languageService
            ->method('getConfiguredLanguageCodes')
            ->willReturn(['ger-DE', 'eng-GB', 'pol-PL']);
        // The repository lists the existing languages in a different order than the configuration
        $languageService
            ->method('loadLanguageListByCode')
            ->willReturnCallback(
                static fn (array $languageCodes): array => array_intersect_key(
                    [
                        'pol-PL' => new Language(['languageCode' => 'pol-PL']),
                        'eng-GB' => new Language(['languageCode' => 'eng-GB']),
                    ],
                    array_flip($languageCodes)
                )
            );

        $contentType = $this->createContentTypeDraft([]);

        $this->contentTypeFieldTypesResolver
            ->method('getMetaFieldTypes')
            ->willReturn([
                self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER => ['meta' => true, 'position' => 1],
            ]);

        $this->fieldTypeService
            ->expects($this->once())
            ->method('getFieldType')
            ->with(self::NON_SINGULAR_FIELD_TYPE_IDENTIFIER)
            ->willReturn($this->createFieldType(false));

        $this->contentTypeService
            ->expects($this->once())
            ->method('addFieldDefinition')
            ->with(
                $contentType,
                self::callback(
                    static fn (FieldDefinitionCreateStruct $struct): bool => $struct->names === ['eng-GB' => 'Label']
                )
            );

        $this->createMetaFieldDefinitionService($this->configResolver, $languageService)
            ->addMetaFieldDefinitions($contentType);
    }

    private function createMetaFieldDefinitionService(
        ConfigResolverInterface $configResolver,
        LanguageService $languageService
    ): MetaFieldDefinitionService {
        $localeConverter = self::createStub(LocaleConverterInterface::class);
        $localeConverter->method('convertToPOSIX')->willReturn('en_GB');

        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturn('Label');

        return new MetaFieldDefinitionService(
            $configResolver,
            $this->contentTypeFieldTypesResolver,
            $this->contentTypeService,
            $this->fieldTypeService,
            $this->fieldsGroupsList,
            new MainLanguageResolver($languageService),
            $localeConverter,
            $translator
        );
    }

    /**
     * @param array<\Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition> $fieldDefinitions
     */
    private function createContentTypeDraft(array $fieldDefinitions): ContentTypeDraftStub
    {
        return new ContentTypeDraftStub(new FieldDefinitionCollection($fieldDefinitions));
    }

    private function createFieldDefinition(
        string $fieldTypeIdentifier,
        string $fieldGroup
    ): FieldDefinition {
        return new FieldDefinition([
            'identifier' => $fieldTypeIdentifier,
            'fieldTypeIdentifier' => $fieldTypeIdentifier,
            'fieldGroup' => $fieldGroup,
        ]);
    }

    private function createFieldType(bool $isSingular): FieldType & Stub
    {
        $fieldType = self::createStub(FieldType::class);
        $fieldType
            ->method('isSingular')
            ->willReturn($isSingular);

        return $fieldType;
    }
}
