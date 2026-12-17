<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Controller;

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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Twig\Environment;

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
     */
    public function testStatusFilterFromQueryIsAppliedOnlyOnList(
        array $attributes,
        NotificationQuery $expectedQuery
    ): void {
        $notificationService = $this->getIbexaTestCore()->getServiceByClassName(NotificationService::class);

        $request = Request::create('/', Request::METHOD_GET, ['search' => ['statuses' => [self::UNREAD_STATUS]]]);
        $request->attributes->add($attributes);

        $response = $this->getIbexaTestCore()->getServiceByClassName(NotificationController::class)->renderNotificationsPageAction($request, 1);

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
     * @return iterable<string, array{array<string, mixed>, NotificationQuery}>
     */
    public static function provideRequestAttributesAndExpectedQuery(): iterable
    {
        yield 'notification panel ignores the filter' => [
            [],
            new NotificationQuery(),
        ];

        yield 'notification list applies the filter' => [
            ['render_all' => true, 'template' => '@ibexadesign/account/notifications/list.html.twig'],
            new NotificationQuery([new Status([self::UNREAD_STATUS])]),
        ];
    }

    public function testPaginationLinksKeepSearchQuery(): void
    {
        $pager = new Pagerfanta(new ArrayAdapter(range(1, 3)));
        $pager->setMaxPerPage(1);

        $content = $this->getIbexaTestCore()->getServiceByClassName(Environment::class)->render('@ibexadesign/ui/pagination.html.twig', [
            'pager' => $pager,
            'paginaton_params' => [
                'routeName' => 'ibexa.notifications.render.all',
                'routeParams' => ['search' => ['statuses' => [self::UNREAD_STATUS]]],
            ],
        ]);

        self::assertStringContainsString('href="/notifications/render/all/2?search%5Bstatuses%5D%5B0%5D=1"', $content);
        self::assertStringContainsString('href="/notifications/render/all/3?search%5Bstatuses%5D%5B0%5D=1"', $content);
    }
}
