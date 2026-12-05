<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Component\Impersonation;

use Ibexa\AdminUi\Component\Impersonation\ImpersonationBannerComponent;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Core\MVC\Symfony\Security\User;
use Ibexa\Tests\AdminUi\Security\Impersonation\UserFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(ImpersonationBannerComponent::class)]
final class ImpersonationBannerComponentTest extends TestCase
{
    private const string FIREWALL_NAME = 'ibexa_front';

    private const string EXIT_PATH = '/admin/view/content/42?_switch_user=_exit';

    public function testRendersBothUsersAndTheExitPath(): void
    {
        $component = $this->createComponent(
            $this->createSwitchUserToken(
                new User(UserFixture::createImpersonated()),
                new User(UserFixture::createImpersonator()),
            ),
            self::EXIT_PATH,
        );

        self::assertSame('jane|admin|' . self::EXIT_PATH, $component->render());
    }

    public function testRendersNothingWhenNotImpersonating(): void
    {
        $component = $this->createComponent(
            new UsernamePasswordToken(new User(UserFixture::createImpersonator()), self::FIREWALL_NAME),
            self::EXIT_PATH,
        );

        self::assertSame('', $component->render());
    }

    public function testRendersNothingWithoutExitPath(): void
    {
        $component = $this->createComponent(
            $this->createSwitchUserToken(
                new User(UserFixture::createImpersonated()),
                new User(UserFixture::createImpersonator()),
            ),
            null,
        );

        self::assertSame('', $component->render());
    }

    public function testRendersNothingForNonRepositoryUsers(): void
    {
        $component = $this->createComponent(
            $this->createSwitchUserToken(new InMemoryUser('jane', null), new InMemoryUser('admin', null)),
            self::EXIT_PATH,
        );

        self::assertSame('', $component->render());
    }

    private function createComponent(
        TokenInterface $token,
        ?string $exitPath
    ): ImpersonationBannerComponent {
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken($token);

        $pathResolver = self::createStub(ImpersonationPathResolverInterface::class);
        $pathResolver->method('getExitPath')->willReturn($exitPath);

        return new ImpersonationBannerComponent(
            new Environment(new ArrayLoader([
                '@ibexadesign/ui/impersonation/banner.html.twig' => '{{ impersonated.login }}|{{ impersonator.login }}|{{ exit_path }}',
            ])),
            $tokenStorage,
            $pathResolver,
        );
    }

    private function createSwitchUserToken(
        UserInterface $impersonated,
        UserInterface $impersonator
    ): SwitchUserToken {
        return new SwitchUserToken(
            $impersonated,
            self::FIREWALL_NAME,
            [],
            new UsernamePasswordToken($impersonator, self::FIREWALL_NAME),
        );
    }
}
