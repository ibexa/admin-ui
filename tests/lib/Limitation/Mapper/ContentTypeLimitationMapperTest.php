<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */

namespace Ibexa\Tests\AdminUi\Limitation\Mapper;

use Ibexa\AdminUi\Limitation\Mapper\ContentTypeLimitationMapper;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation\ContentTypeLimitation;
use Ibexa\Core\Repository\Values\ContentType\ContentType as CoreContentType;
use Ibexa\Core\Repository\Values\ContentType\ContentTypeGroup;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\Forms;

class ContentTypeLimitationMapperTest extends TestCase
{
    private const EXAMPLE_CONTENT_TYPE_ID_A = 1;
    private const EXAMPLE_CONTENT_TYPE_ID_B = 2;
    private const EXAMPLE_CONTENT_TYPE_ID_C = 3;

    private ContentTypeService & MockObject $contentTypeService;

    private LoggerInterface & MockObject $logger;

    private ContentTypeLimitationMapper $mapper;

    protected function setUp(): void
    {
        $this->contentTypeService = $this->createMock(ContentTypeService::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->mapper = new ContentTypeLimitationMapper($this->contentTypeService);
        $this->mapper->setLogger($this->logger);
    }

    public function testMapLimitationValue(): void
    {
        $values = [
            self::EXAMPLE_CONTENT_TYPE_ID_A,
            self::EXAMPLE_CONTENT_TYPE_ID_B,
            self::EXAMPLE_CONTENT_TYPE_ID_C,
        ];

        $expected = [
            $this->createMock(ContentType::class),
            $this->createMock(ContentType::class),
            $this->createMock(ContentType::class),
        ];

        $contentTypesById = [];
        foreach ($values as $i => $value) {
            $contentTypesById[$value] = $expected[$i];
        }

        $this->contentTypeService
            ->expects(self::exactly(count($values)))
            ->method('loadContentType')
            ->willReturnCallback(static function (int $contentTypeId) use ($contentTypesById): ContentType {
                self::assertArrayHasKey($contentTypeId, $contentTypesById);

                return $contentTypesById[$contentTypeId];
            });

        $result = $this->mapper->mapLimitationValue(new ContentTypeLimitation([
            'limitationValues' => $values,
        ]));

        self::assertEquals($expected, $result);
        self::assertCount(3, $result);
    }

    public function testMapLimitationValueWithNotExistingContentType(): void
    {
        $this->contentTypeService
            ->expects(self::once())
            ->method('loadContentType')
            ->with(self::EXAMPLE_CONTENT_TYPE_ID_A)
            ->willThrowException($this->createMock(NotFoundException::class));

        $this->logger
            ->expects(self::once())
            ->method('error')
            ->with('Could not map the Limitation value: could not find a content type with ID ' . self::EXAMPLE_CONTENT_TYPE_ID_A);

        $actual = $this->mapper->mapLimitationValue(new ContentTypeLimitation([
            'limitationValues' => [self::EXAMPLE_CONTENT_TYPE_ID_A],
        ]));

        self::assertEmpty($actual);
    }

    public function testMapLimitationFormDistinguishesContentTypesWithSameName(): void
    {
        $group = new ContentTypeGroup(['id' => 1, 'identifier' => 'Content']);

        $contentTypeService = $this->createStub(ContentTypeService::class);
        $contentTypeService
            ->method('loadContentTypeGroups')
            ->willReturn([$group]);
        $contentTypeService
            ->method('loadContentTypes')
            ->willReturn([
                $this->createContentType(self::EXAMPLE_CONTENT_TYPE_ID_A, 'project_a', 'Projects'),
                $this->createContentType(self::EXAMPLE_CONTENT_TYPE_ID_B, 'project_b', 'Projects'),
                $this->createContentType(self::EXAMPLE_CONTENT_TYPE_ID_C, 'article', 'Article'),
            ]);

        $form = Forms::createFormFactory()->createBuilder()->getForm();

        $mapper = new ContentTypeLimitationMapper($contentTypeService);
        $mapper->mapLimitationForm($form, new ContentTypeLimitation());

        self::assertSame(
            [
                'Article' => self::EXAMPLE_CONTENT_TYPE_ID_C,
                'Projects (project_a)' => self::EXAMPLE_CONTENT_TYPE_ID_A,
                'Projects (project_b)' => self::EXAMPLE_CONTENT_TYPE_ID_B,
            ],
            $form->get('limitationValues')->getConfig()->getOption('choices')
        );
    }

    private function createContentType(
        int $id,
        string $identifier,
        string $name
    ): CoreContentType {
        return new CoreContentType([
            'id' => $id,
            'identifier' => $identifier,
            'mainLanguageCode' => 'eng-GB',
            'names' => ['eng-GB' => $name],
        ]);
    }
}
