<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Menu\Listener;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use JMS\TranslationBundle\Model\Message;
use JMS\TranslationBundle\Translation\TranslationContainerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class ImpersonationMenuSubscriber implements EventSubscriberInterface, TranslationContainerInterface
{
    public const string ITEM_IMPERSONATE = 'content__sidebar_right__impersonate';

    public const string ITEM_EXIT_IMPERSONATION = 'user__exit_impersonation';

    private const int IMPERSONATE_ORDER_NUMBER = 25;

    private const int EXIT_IMPERSONATION_ORDER_NUMBER = 55;

    public function __construct(
        private UserService $userService,
        private ImpersonationPathResolverInterface $impersonationPathResolver,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigureMenuEvent::CONTENT_SIDEBAR_RIGHT => 'onContentSidebarRightConfigure',
            ConfigureMenuEvent::USER_MENU => 'onUserMenuConfigure',
        ];
    }

    public function onContentSidebarRightConfigure(ConfigureMenuEvent $event): void
    {
        $content = $event->getOptions()['content'] ?? null;
        if (!$content instanceof Content || !$this->userService->isUser($content)) {
            return;
        }

        try {
            $user = $this->userService->loadUser($content->getId());
        } catch (NotFoundException | UnauthorizedException) {
            return;
        }

        $path = $this->impersonationPathResolver->getImpersonationPath($user);
        if ($path === null) {
            return;
        }

        $event->getMenu()->addChild(self::ITEM_IMPERSONATE, [
            'uri' => $path,
            'extras' => [
                'icon' => 'incognito',
                'orderNumber' => self::IMPERSONATE_ORDER_NUMBER,
                'translation_domain' => 'ibexa_menu',
            ],
        ]);
    }

    public function onUserMenuConfigure(ConfigureMenuEvent $event): void
    {
        $path = $this->impersonationPathResolver->getExitPath();
        if ($path === null) {
            return;
        }

        $event->getMenu()->addChild(self::ITEM_EXIT_IMPERSONATION, [
            'uri' => $path,
            'extras' => [
                'icon' => 'arrows-reload-user',
                'orderNumber' => self::EXIT_IMPERSONATION_ORDER_NUMBER,
                'translation_domain' => 'ibexa_menu',
            ],
        ]);
    }

    public static function getTranslationMessages(): array
    {
        return [
            (new Message(self::ITEM_IMPERSONATE, 'ibexa_menu'))->setDesc('Impersonate'),
            (new Message(self::ITEM_EXIT_IMPERSONATION, 'ibexa_menu'))->setDesc('Exit impersonation'),
        ];
    }
}
