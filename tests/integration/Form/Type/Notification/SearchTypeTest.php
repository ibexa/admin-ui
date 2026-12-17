<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Form\Type\Notification;

use Ibexa\AdminUi\Form\Type\Notification\SearchType;
use Ibexa\Bundle\AdminUi\Form\Data\SearchQueryData;
use Ibexa\Contracts\Core\Test\IbexaKernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @covers \Ibexa\AdminUi\Form\Type\Notification\SearchType
 */
final class SearchTypeTest extends IbexaKernelTestCase
{
    public function testFormIsSubmittedWithGetWithoutCsrfProtection(): void
    {
        $config = $this->createForm()->getConfig();

        self::assertSame(Request::METHOD_GET, $config->getMethod());
        self::assertFalse($config->getOption('csrf_protection'));

        $resolver = new OptionsResolver();
        $config->getType()->getInnerType()->configureOptions($resolver);

        self::assertFalse($resolver->resolve()['csrf_protection'] ?? null);
    }

    /**
     * @dataProvider provideValidQuery
     *
     * @param array<string, mixed> $query
     * @param array<string> $expectedStatuses
     */
    public function testFiltersFromQueryAreSubmittedWithoutToken(
        array $query,
        ?string $expectedType,
        array $expectedStatuses
    ): void {
        $form = $this->handleQuery($query);

        self::assertTrue($form->isSubmitted());
        self::assertTrue($form->isValid(), (string)$form->getErrors(true));

        $data = $form->getData();
        self::assertInstanceOf(SearchQueryData::class, $data);
        self::assertSame($expectedType, $data->getType());
        self::assertEquals($expectedStatuses, $data->getStatuses());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string|null, array<string>}>
     */
    public static function provideValidQuery(): iterable
    {
        yield 'type' => [
            ['type' => 'system'],
            'system',
            [],
        ];

        yield 'status' => [
            ['statuses' => ['1']],
            null,
            ['1'],
        ];
    }

    /**
     * @dataProvider provideInvalidQuery
     *
     * @param array<string, mixed> $query
     */
    public function testFiltersOutsideChoiceListAreInvalid(array $query): void
    {
        $form = $this->handleQuery($query);

        self::assertTrue($form->isSubmitted());
        self::assertFalse($form->isValid());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideInvalidQuery(): iterable
    {
        yield 'unknown type' => [['type' => 'unknown_type']];
        yield 'unknown status' => [['statuses' => ['5']]];
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return FormInterface<SearchQueryData|null>
     */
    private function handleQuery(array $query): FormInterface
    {
        $form = $this->createForm();
        $form->handleRequest(Request::create('/', Request::METHOD_GET, [$form->getName() => $query]));

        return $form;
    }

    /**
     * @return FormInterface<SearchQueryData|null>
     */
    private function createForm(): FormInterface
    {
        return self::getServiceByClassName(FormFactoryInterface::class)->create(SearchType::class);
    }
}
