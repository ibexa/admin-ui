<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Menu\Listener;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Menu\Listener\ImpersonationMenuSubscriber;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\User\User;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Tests\AdminUi\Security\Impersonation\UserFixture;
use Knp\Menu\ItemInterface;
use Knp\Menu\MenuFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImpersonationMenuSubscriber::class)]
final class ImpersonationMenuSubscriberTest extends TestCase
{
    private const string IMPERSONATION_PATH = '/admin/dashboard?_switch_user=jane';

    private const string EXIT_PATH = '/admin/view/content/42?_switch_user=_exit';

    public function testAddsImpersonateItemForTheViewedUser(): void
    {
        $user = UserFixture::createImpersonated();
        $subscriber = new ImpersonationMenuSubscriber(
            $this->createUserService($user),
            $this->createPathResolver(impersonableUser: $user),
        );

        $menu = $this->configureContentSidebar($subscriber, ['content' => UserFixture::createContent(UserFixture::IMPERSONATED_ID)]);

        $item = $menu->getChild(ImpersonationMenuSubscriber::ITEM_IMPERSONATE);
        self::assertNotNull($item);
        self::assertSame(self::IMPERSONATION_PATH, $item->getUri());
        self::assertSame('ibexa_menu', $item->getExtra('translation_domain'));
    }

    /**
     * @return iterable<string, array{options: array<string, mixed>, isUser: bool, userExists: bool, impersonable: bool}>
     */
    public static function provideContentSidebarsWithoutImpersonateItem(): iterable
    {
        $content = UserFixture::createContent(UserFixture::IMPERSONATED_ID);

        yield 'no content' => [
            'options' => [],
            'isUser' => true,
            'userExists' => true,
            'impersonable' => true,
        ];
        yield 'content is not a user' => [
            'options' => ['content' => $content],
            'isUser' => false,
            'userExists' => true,
            'impersonable' => true,
        ];
        yield 'user cannot be loaded' => [
            'options' => ['content' => $content],
            'isUser' => true,
            'userExists' => false,
            'impersonable' => true,
        ];
        yield 'user cannot be impersonated' => [
            'options' => ['content' => $content],
            'isUser' => true,
            'userExists' => true,
            'impersonable' => false,
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideContentSidebarsWithoutImpersonateItem')]
    public function testSkipsImpersonateItem(
        array $options,
        bool $isUser,
        bool $userExists,
        bool $impersonable
    ): void {
        $user = UserFixture::createImpersonated();
        $subscriber = new ImpersonationMenuSubscriber(
            $this->createUserService($user, $isUser, $userExists),
            $this->createPathResolver(impersonableUser: $impersonable ? $user : null),
        );

        $menu = $this->configureContentSidebar($subscriber, $options);

        self::assertNull($menu->getChild(ImpersonationMenuSubscriber::ITEM_IMPERSONATE));
    }

    public function testAddsExitItemWhileImpersonating(): void
    {
        $subscriber = new ImpersonationMenuSubscriber(
            self::createStub(UserService::class),
            $this->createPathResolver(exitPath: self::EXIT_PATH),
        );

        $item = $this->configureUserMenu($subscriber)->getChild(ImpersonationMenuSubscriber::ITEM_EXIT_IMPERSONATION);

        self::assertNotNull($item);
        self::assertSame(self::EXIT_PATH, $item->getUri());
        self::assertSame('ibexa_menu', $item->getExtra('translation_domain'));
    }

    public function testSkipsExitItemWhenNotImpersonating(): void
    {
        $subscriber = new ImpersonationMenuSubscriber(
            self::createStub(UserService::class),
            $this->createPathResolver(),
        );

        self::assertNull(
            $this->configureUserMenu($subscriber)->getChild(ImpersonationMenuSubscriber::ITEM_EXIT_IMPERSONATION)
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    private function configureContentSidebar(
        ImpersonationMenuSubscriber $subscriber,
        array $options
    ): ItemInterface {
        $factory = new MenuFactory();
        $event = new ConfigureMenuEvent($factory, $factory->createItem('root'), $options);

        $subscriber->onContentSidebarRightConfigure($event);

        return $event->getMenu();
    }

    private function configureUserMenu(ImpersonationMenuSubscriber $subscriber): ItemInterface
    {
        $factory = new MenuFactory();
        $event = new ConfigureMenuEvent($factory, $factory->createItem('root'));

        $subscriber->onUserMenuConfigure($event);

        return $event->getMenu();
    }

    private function createUserService(
        User $user,
        bool $isUser = true,
        bool $userExists = true
    ): UserService {
        $userService = self::createStub(UserService::class);
        $userService->method('isUser')->willReturn($isUser);
        if ($userExists) {
            $userService->method('loadUser')->willReturnMap([[$user->getUserId(), [], $user]]);
        } else {
            $userService->method('loadUser')->willThrowException(new NotFoundException('User', $user->getUserId()));
        }

        return $userService;
    }

    private function createPathResolver(
        ?User $impersonableUser = null,
        ?string $exitPath = null
    ): ImpersonationPathResolverInterface {
        $resolver = self::createStub(ImpersonationPathResolverInterface::class);
        $resolver->method('getImpersonationPath')->willReturnCallback(
            static fn (User $user): ?string => $user === $impersonableUser ? self::IMPERSONATION_PATH : null,
        );
        $resolver->method('getExitPath')->willReturn($exitPath);

        return $resolver;
    }
}
