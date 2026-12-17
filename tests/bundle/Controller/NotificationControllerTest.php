<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\AdminUi\Controller;

use Ibexa\AdminUi\Form\Factory\FormFactory;
use Ibexa\AdminUi\Form\SubmitHandler;
use Ibexa\Bundle\AdminUi\Controller\NotificationController;
use Ibexa\Bundle\AdminUi\Form\Data\SearchQueryData;
use Ibexa\Contracts\AdminUi\Notification\TranslatableNotificationHandlerInterface;
use Ibexa\Contracts\Core\Repository\NotificationService;
use Ibexa\Contracts\Core\Repository\Values\Notification\NotificationList;
use Ibexa\Contracts\Core\Repository\Values\Notification\Query\Criterion\Type;
use Ibexa\Contracts\Core\Repository\Values\Notification\Query\CriterionInterface;
use Ibexa\Contracts\Core\Repository\Values\Notification\Query\NotificationQuery;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Notification\Renderer\Registry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class NotificationControllerTest extends TestCase
{
    private const FILTERED_TYPE = 'DateBasedPublisher:Hidden';

    /** @var NotificationService&MockObject */
    private MockObject $notificationService;

    /** @var FormInterface<SearchQueryData|null>&Stub */
    private Stub $searchForm;

    private Container $container;

    private NotificationController $controller;

    protected function setUp(): void
    {
        $this->notificationService = $this->createMock(NotificationService::class);
        $this->notificationService->method('findNotifications')->willReturn(new NotificationList());
        $this->notificationService->method('loadNotifications')->willReturn(new NotificationList());

        $configResolver = $this->createStub(ConfigResolverInterface::class);
        $configResolver->method('getParameter')->willReturn(10);

        $deleteForm = $this->createStub(FormInterface::class);
        $deleteForm->method('createView')->willReturn(new FormView());

        $formFactory = $this->createStub(FormFactory::class);
        $formFactory->method('deleteNotification')->willReturn($deleteForm);

        $this->searchForm = $this->createStub(FormInterface::class);
        $this->searchForm->method('createView')->willReturn(new FormView());

        $symfonyFormFactory = $this->createStub(FormFactoryInterface::class);
        $symfonyFormFactory->method('create')->willReturn($this->searchForm);

        $this->container = new Container();
        $this->container->set('form.factory', $symfonyFormFactory);
        $this->container->set('twig', $this->createStub(Environment::class));

        $this->controller = new NotificationController(
            $this->notificationService,
            new Registry(),
            $this->createStub(TranslatorInterface::class),
            $configResolver,
            $formFactory,
            $this->createStub(SubmitHandler::class),
            $this->createStub(TranslatableNotificationHandlerInterface::class),
        );
        $this->controller->setContainer($this->container);
    }

    /**
     * @dataProvider provideRequestAttributesAndExpectedCriteria
     *
     * @param array<string, mixed> $attributes
     * @param array<CriterionInterface> $expectedCriteria
     */
    public function testRenderNotificationsPageAppliesSubmittedFiltersOnlyOnList(
        array $attributes,
        bool $isFormSubmitted,
        bool $isFormValid,
        array $expectedCriteria
    ): void {
        $searchQueryData = new SearchQueryData();
        $searchQueryData->setType(self::FILTERED_TYPE);

        $this->searchForm->method('isSubmitted')->willReturn($isFormSubmitted);
        $this->searchForm->method('isValid')->willReturn($isFormValid);
        $this->searchForm->method('getData')->willReturn($searchQueryData);

        $this->notificationService
            ->expects(self::once())
            ->method('getNotificationCount')
            ->with(self::callback(static function (NotificationQuery $query) use ($expectedCriteria): bool {
                self::assertEquals($expectedCriteria, $query->getCriteria());

                return true;
            }))
            ->willReturn(0);

        $this->controller->renderNotificationsPageAction(new Request([], [], $attributes), 1);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, bool, bool, array<CriterionInterface>}>
     */
    public static function provideRequestAttributesAndExpectedCriteria(): iterable
    {
        yield 'notification panel ignores submitted filters' => [
            [],
            true,
            true,
            [],
        ];

        yield 'notification list applies submitted filters' => [
            ['render_all' => true],
            true,
            true,
            [new Type(self::FILTERED_TYPE)],
        ];

        yield 'notification list without submitted filters' => [
            ['render_all' => true],
            false,
            true,
            [],
        ];

        yield 'notification list ignores invalid filters' => [
            ['render_all' => true],
            true,
            false,
            [],
        ];
    }

    public function testNotificationListPaginationKeepsSearchQuery(): void
    {
        $search = ['type' => self::FILTERED_TYPE];
        $request = new Request(['search' => $search], [], [
            'render_all' => true,
            'template' => '@ibexadesign/account/notifications/list_all.html.twig',
        ]);

        $this->notificationService->method('getNotificationCount')->willReturn(20);
        $this->container->set('twig', $this->createNotificationListTwig($request));

        $response = $this->controller->renderNotificationsPageAction($request, 1);

        self::assertStringContainsString(
            json_encode(['search' => $search], JSON_THROW_ON_ERROR),
            (string)$response->getContent()
        );
    }

    public function testDeleteNotificationsRedirectsToListWithSearchQuery(): void
    {
        $search = ['type' => self::FILTERED_TYPE];

        $router = $this->createMock(UrlGeneratorInterface::class);
        $router
            ->expects(self::once())
            ->method('generate')
            ->with('ibexa.notifications.render.all', ['search' => $search])
            ->willReturn('/notifications/render/all');
        $this->container->set('router', $router);

        $response = $this->controller->deleteNotificationsAction(
            new Request(['search' => $search, 'other' => 'value'])
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
    }

    private function createNotificationListTwig(Request $request): Environment
    {
        $templates = new FilesystemLoader();
        $templates->addPath(dirname(__DIR__, 3) . '/src/bundle/Resources/views/themes/admin', 'ibexadesign');

        $twig = new Environment(new ChainLoader([
            new ArrayLoader([
                '@ibexadesign/ui/layout.html.twig' => '{% block content %}{% endblock %}',
                '@ibexadesign/ui/component/macros.html.twig' => '{% macro results_headline(count) %}{% endmacro %}',
                '@ibexadesign/ui/component/table/table.html.twig' => '',
                '@ibexadesign/ui/modal/bulk_delete_confirmation.html.twig' => '',
                '@ibexadesign/account/notifications/filters.html.twig' => '',
                '@ibexadesign/ui/pagination.html.twig' => '{{ paginaton_params.routeParams|json_encode|raw }}',
            ]),
            $templates,
        ]));
        $twig->addGlobal('app', ['request' => $request]);
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new FormExtension());
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            FormRenderer::class => fn (): FormRenderer => $this->createStub(FormRenderer::class),
        ]));
        $twig->registerUndefinedFilterCallback(
            static fn (string $name): TwigFilter => new TwigFilter($name, static fn ($value): string => (string)$value)
        );
        $twig->registerUndefinedFunctionCallback(
            static fn (string $name): TwigFunction => new TwigFunction($name, static fn (): string => '')
        );

        return $twig;
    }
}
