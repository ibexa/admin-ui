<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Component\Impersonation;

use Ibexa\AdminUi\Component\Impersonation\UserProfileImpersonationComponent;
use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolverInterface;
use Ibexa\Contracts\Core\Repository\Values\User\User;
use Ibexa\Tests\AdminUi\Security\Impersonation\UserFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(UserProfileImpersonationComponent::class)]
final class UserProfileImpersonationComponentTest extends TestCase
{
    private const string IMPERSONATION_PATH = '/admin/dashboard?_switch_user=jane';

    public function testRendersTheImpersonationPathOfTheProfileUser(): void
    {
        $user = UserFixture::createImpersonated();

        self::assertSame(
            'jane|' . self::IMPERSONATION_PATH,
            $this->createComponent($user)->render(['user' => $user]),
        );
    }

    /**
     * @return iterable<string, array{parameters: array<string, mixed>}>
     */
    public static function provideParametersWithoutUser(): iterable
    {
        yield 'no user' => ['parameters' => []];
        yield 'user is not a repository user' => ['parameters' => ['user' => 'jane']];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[DataProvider('provideParametersWithoutUser')]
    public function testRendersNothingWithoutUser(array $parameters): void
    {
        self::assertSame('', $this->createComponent(UserFixture::createImpersonated())->render($parameters));
    }

    public function testRendersNothingWhenTheUserCannotBeImpersonated(): void
    {
        self::assertSame(
            '',
            $this->createComponent(null)->render(['user' => UserFixture::createImpersonated()]),
        );
    }

    private function createComponent(?User $impersonableUser): UserProfileImpersonationComponent
    {
        $pathResolver = self::createStub(ImpersonationPathResolverInterface::class);
        $pathResolver->method('getImpersonationPath')->willReturnCallback(
            static fn (User $user): ?string => $user === $impersonableUser ? self::IMPERSONATION_PATH : null,
        );

        return new UserProfileImpersonationComponent(
            new Environment(new ArrayLoader([
                '@ibexadesign/ui/impersonation/user_profile_block.html.twig' => '{{ user.login }}|{{ impersonation_path }}',
            ])),
            $pathResolver,
        );
    }
}
