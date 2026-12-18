<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Controller;

use Ibexa\AdminUi\Form\Type\Notification\NotificationSelectionType;
use Ibexa\AdminUi\Form\Type\Notification\SearchType;
use Ibexa\Bundle\AdminUi\Controller\NotificationController;
use Ibexa\Contracts\Core\Repository\NotificationService;
use Ibexa\Contracts\Core\Repository\Values\Notification\Query\Criterion\Status;
use Ibexa\Contracts\Core\Repository\Values\Notification\Query\NotificationQuery;
use Ibexa\Contracts\Test\Core\IbexaKernelTestCase;
use Ibexa\Core\MVC\Symfony\Event\ScopeChangeEvent;
use Ibexa\Core\MVC\Symfony\MVCEvents;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Twig\Environment;
use Twig\Extra\String\StringExtension;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

/**
 * @covers \Ibexa\Bundle\AdminUi\Controller\NotificationController
 */
final class NotificationControllerTest extends IbexaKernelTestCase
{
    private const UNREAD_STATUS = '1';

    protected function setUp(): void
    {
        self::bootKernel();
        $this->getIbexaTestCore()->setAdministratorUser();

        $this->getIbexaTestCore()->getServiceByClassName(TokenStorageInterface::class)->setToken(
            new UsernamePasswordToken(new InMemoryUser('admin', null), 'admin', ['ROLE_USER'])
        );

        $this->getIbexaTestCore()->getServiceByClassName(EventDispatcherInterface::class)->dispatch(
            new ScopeChangeEvent(new SiteAccess('admin')),
            MVCEvents::CONFIG_SCOPE_CHANGE
        );
    }

    /**
     * @dataProvider provideRequestAttributesAndExpectedQuery
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $query
     */
    public function testStatusFilterFromQueryIsAppliedOnlyOnList(
        array $attributes,
        array $query,
        NotificationQuery $expectedQuery
    ): void {
        $notificationService = $this->getIbexaTestCore()->getServiceByClassName(NotificationService::class);

        $request = Request::create('/', Request::METHOD_GET, $query);
        $request->attributes->add($attributes);

        $response = $this->getIbexaTestCore()
            ->getServiceByClassName(NotificationController::class)
            ->renderNotificationsPageAction($request, 1);

        self::assertNotSame(
            $notificationService->getNotificationCount(),
            $notificationService->getNotificationCount(new NotificationQuery([new Status([self::UNREAD_STATUS])]))
        );
        self::assertStringContainsString(
            sprintf('data-notifications-total="%d"', $notificationService->getNotificationCount($expectedQuery)),
            (string)$response->getContent()
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>, NotificationQuery}>
     */
    public static function provideRequestAttributesAndExpectedQuery(): iterable
    {
        $listAttributes = ['render_all' => true, 'template' => '@ibexadesign/account/notifications/list.html.twig'];
        $unreadQuery = ['search' => ['statuses' => [self::UNREAD_STATUS]]];

        yield 'notification panel ignores the filter' => [
            [],
            $unreadQuery,
            new NotificationQuery(),
        ];

        yield 'notification list applies the filter' => [
            $listAttributes,
            $unreadQuery,
            new NotificationQuery([new Status([self::UNREAD_STATUS])]),
        ];

        yield 'notification list without submitted filters' => [
            $listAttributes,
            [],
            new NotificationQuery(),
        ];

        yield 'notification list ignores invalid filters' => [
            $listAttributes,
            ['search' => ['statuses' => ['5']]],
            new NotificationQuery(),
        ];
    }

    public function testListTemplateKeepsSearchQueryInUrls(): void
    {
        $query = ['search' => ['statuses' => [self::UNREAD_STATUS]]];
        $request = Request::create('/', Request::METHOD_GET, $query);

        $formFactory = $this->getIbexaTestCore()->getServiceByClassName(FormFactoryInterface::class);
        $pager = new Pagerfanta(new ArrayAdapter(range(1, 3)));
        $pager->setMaxPerPage(1);

        $twig = $this->getIbexaTestCore()->getServiceByClassName(Environment::class);
        $twig->addExtension(new StringExtension());
        $twig->setLoader(new ChainLoader([
            new ArrayLoader(['@ibexadesign/ui/layout.html.twig' => '{% block content %}{% endblock %}']),
            $twig->getLoader(),
        ]));

        $content = $twig
            ->load('@ibexadesign/account/notifications/list_all.html.twig')
            ->render([
                'app' => (object)['request' => $request],
                'delete_form' => $formFactory->create(NotificationSelectionType::class)->createView(),
                'search_form' => $formFactory->create(SearchType::class)->createView(),
                'pager' => $pager,
                'no_items' => false,
                'notifications' => [],
                'notifications_count_interval' => 10,
            ]);

        self::assertStringContainsString('action="/notification/delete-multiple?search%5Bstatuses%5D%5B0%5D=1"', $content);
        self::assertStringContainsString('name="search" method="get" action="/notifications/render/all"', $content);
        self::assertStringContainsString('href="/notifications/render/all/2?search%5Bstatuses%5D%5B0%5D=1"', $content);
        self::assertStringContainsString('href="/notifications/render/all/3?search%5Bstatuses%5D%5B0%5D=1"', $content);
    }
}
