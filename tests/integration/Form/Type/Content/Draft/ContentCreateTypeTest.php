<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Form\Type\Content\Draft;

use Ibexa\AdminUi\Form\Data\Content\Draft\ContentCreateData;
use Ibexa\AdminUi\Form\Factory\FormFactory;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Test\IbexaKernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\FormFactoryInterface;

final class ContentCreateTypeTest extends IbexaKernelTestCase
{
    private const ROOT_LOCATION_ID = 2;
    private const MEDIA_LOCATION_ID = 43;

    protected function setUp(): void
    {
        self::bootKernel();
        self::setAdministratorUser();
    }

    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function provideParentLocations(): iterable
    {
        yield 'location offering the content type' => [self::ROOT_LOCATION_ID, true];
        yield 'location not offering the content type' => [self::MEDIA_LOCATION_ID, false];
    }

    #[DataProvider('provideParentLocations')]
    public function testContentTypeIsResolvedInSubmittedParentLocationOfFormBuiltWithoutOne(
        int $parentLocationId,
        bool $isValid
    ): void {
        $this->offerContentGroupOnlyInRootLocation();

        $form = self::getServiceByClassName(FormFactory::class)->createContent(null, 'content_create');
        $form->submit(self::getSubmittedData($parentLocationId));

        self::assertSame($isValid, $form->isValid(), (string)$form->getErrors(true));
    }

    public function testContentTypeFieldReplacedByExtendingTypeIsKept(): void
    {
        $this->offerContentGroupOnlyInRootLocation();

        $form = self::getServiceByClassName(FormFactoryInterface::class, 'form.factory')->createNamed(
            'content_create',
            ContentTypeReplacingContentCreateType::class,
            new ContentCreateData()
        );
        $form->submit(self::getSubmittedData(self::MEDIA_LOCATION_ID));

        self::assertTrue($form->isValid(), (string)$form->getErrors(true));
    }

    public function testFormKeepsContentTypesOfItsLocationWhenAnotherFormIsBuiltBeforeItsSubmit(): void
    {
        $this->offerContentGroupOnlyInRootLocation();
        $formFactory = self::getServiceByClassName(FormFactory::class);
        $rootLocation = self::getServiceByClassName(LocationService::class)->loadLocation(self::ROOT_LOCATION_ID);

        $form = $formFactory->createContent(new ContentCreateData(null, $rootLocation), 'content_create');
        $formFactory->createContent(null, 'content_tree_content_create');
        $form->submit(self::getSubmittedData(self::ROOT_LOCATION_ID));

        self::assertTrue($form->isValid(), (string)$form->getErrors(true));
    }

    private function offerContentGroupOnlyInRootLocation(): void
    {
        self::getServiceByClassName(ContentGroupOfferingSubscriber::class)->offerContentGroupOnlyIn(self::ROOT_LOCATION_ID);
    }

    /**
     * @return array{content_type: string, parent_location: string, language: string}
     */
    private static function getSubmittedData(int $parentLocationId): array
    {
        return [
            'content_type' => 'folder',
            'parent_location' => (string)$parentLocationId,
            'language' => 'eng-GB',
        ];
    }
}
