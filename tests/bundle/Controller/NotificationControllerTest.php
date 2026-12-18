<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\AdminUi\Controller;

use Ibexa\AdminUi\Form\Data\Notification\NotificationSelectionData;
use Ibexa\AdminUi\Form\Factory\FormFactory;
use Ibexa\AdminUi\Form\SubmitHandler;
use Ibexa\Bundle\AdminUi\Controller\NotificationController;
use Ibexa\Contracts\AdminUi\Notification\TranslatableNotificationHandlerInterface;
use Ibexa\Contracts\Core\Repository\NotificationService;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Notification\Renderer\Registry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class NotificationControllerTest extends TestCase
{
    private const FILTERED_TYPE = 'DateBasedPublisher:Hidden';

    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container();
    }

    /**
     * @dataProvider provideDeleteFormStates
     */
    public function testDeleteNotificationsRedirectsToListWithSearchQuery(
        bool $isFormSubmitted,
        bool $isFormValid,
        bool $isHandlerCalled
    ): void {
        $search = ['type' => self::FILTERED_TYPE];

        $deleteForm = $this->createStub(FormInterface::class);
        $deleteForm->method('isSubmitted')->willReturn($isFormSubmitted);
        $deleteForm->method('isValid')->willReturn($isFormValid);

        $formFactory = $this->createStub(FormFactory::class);
        $formFactory->method('deleteNotification')->willReturn($deleteForm);

        $submitHandler = $this->createStub(SubmitHandler::class);
        if ($isHandlerCalled) {
            $submitHandler->method('handle')->willReturnCallback(
                static fn (FormInterface $form, callable $handler): ?Response => $handler(new NotificationSelectionData())
            );
        }

        $router = $this->createMock(UrlGeneratorInterface::class);
        $router
            ->expects(self::once())
            ->method('generate')
            ->with('ibexa.notifications.render.all', ['search' => $search])
            ->willReturn('/notifications/render/all');
        $this->container->set('router', $router);

        $controller = new NotificationController(
            $this->createStub(NotificationService::class),
            new Registry(),
            $this->createStub(TranslatorInterface::class),
            $this->createStub(ConfigResolverInterface::class),
            $formFactory,
            $submitHandler,
            $this->createStub(TranslatableNotificationHandlerInterface::class),
        );
        $controller->setContainer($this->container);

        $response = $controller->deleteNotificationsAction(
            new Request(['search' => $search, 'other' => 'value'])
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
    }

    /**
     * @return iterable<string, array{bool, bool, bool}>
     */
    public static function provideDeleteFormStates(): iterable
    {
        yield 'form not submitted' => [false, false, false];
        yield 'form invalid' => [true, false, false];
        yield 'form valid, handler returns nothing' => [true, true, false];
        yield 'form valid, notifications deleted' => [true, true, true];
    }
}
