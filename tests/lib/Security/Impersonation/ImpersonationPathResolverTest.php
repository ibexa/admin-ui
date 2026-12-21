<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\AdminUi\Security\Impersonation;

use Ibexa\AdminUi\Security\Impersonation\ImpersonationPathResolver;
use Ibexa\Contracts\Core\Repository\Values\User\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;

#[CoversClass(ImpersonationPathResolver::class)]
final class ImpersonationPathResolverTest extends TestCase
{
    private const string FIREWALL_NAME = 'ibexa_front';

    private const string IMPERSONATION_ROLE = 'ROLE_CONFIGURED_FOR_SWITCH_USER';

    private const string ORIGINATED_FROM_URI = '/admin/view/content/42';

    private const array SWITCH_USER_CONFIGURATION = [
        'parameter' => '_switch_user',
        'role' => self::IMPERSONATION_ROLE,
    ];

    public function testGetImpersonationPathChecksTheConfiguredRole(): void
    {
        $target = UserFixture::createImpersonated();
        $resolver = $this->createResolver(
            $this->createToken(),
            self::SWITCH_USER_CONFIGURATION,
            grantedTarget: $target,
        );

        self::assertSame('/?_switch_user=jane', $resolver->getImpersonationPath($target));
    }

    /**
     * @return iterable<string, array{
     *     impersonating: bool,
     *     switchUserConfiguration: array{parameter: string, role: string}|null,
     *     granted: bool,
     *     withMainRequest: bool,
     * }>
     */
    public static function provideCasesWithoutImpersonationPath(): iterable
    {
        yield 'already impersonating' => [
            'impersonating' => true,
            'switchUserConfiguration' => self::SWITCH_USER_CONFIGURATION,
            'granted' => true,
            'withMainRequest' => true,
        ];
        yield 'firewall without switch_user' => [
            'impersonating' => false,
            'switchUserConfiguration' => null,
            'granted' => true,
            'withMainRequest' => true,
        ];
        yield 'configured role not granted' => [
            'impersonating' => false,
            'switchUserConfiguration' => self::SWITCH_USER_CONFIGURATION,
            'granted' => false,
            'withMainRequest' => true,
        ];
        yield 'no main request' => [
            'impersonating' => false,
            'switchUserConfiguration' => self::SWITCH_USER_CONFIGURATION,
            'granted' => true,
            'withMainRequest' => false,
        ];
    }

    /**
     * @param array{parameter: string, role: string}|null $switchUserConfiguration
     */
    #[DataProvider('provideCasesWithoutImpersonationPath')]
    public function testGetImpersonationPathReturnsNull(
        bool $impersonating,
        ?array $switchUserConfiguration,
        bool $granted,
        bool $withMainRequest
    ): void {
        $target = UserFixture::createImpersonated();
        $resolver = $this->createResolver(
            $impersonating ? $this->createSwitchUserToken() : $this->createToken(),
            $switchUserConfiguration,
            grantedTarget: $granted ? $target : null,
            withMainRequest: $withMainRequest,
        );

        self::assertNull($resolver->getImpersonationPath($target));
    }

    public function testGetExitPathReturnsToTheOriginatingPage(): void
    {
        $resolver = $this->createResolver($this->createSwitchUserToken(), self::SWITCH_USER_CONFIGURATION);

        self::assertSame(self::ORIGINATED_FROM_URI . '?_switch_user=_exit', $resolver->getExitPath());
    }

    /**
     * @return iterable<string, array{
     *     impersonating: bool,
     *     switchUserConfiguration: array{parameter: string, role: string}|null,
     * }>
     */
    public static function provideCasesWithoutExitPath(): iterable
    {
        yield 'not impersonating' => [
            'impersonating' => false,
            'switchUserConfiguration' => self::SWITCH_USER_CONFIGURATION,
        ];
        yield 'firewall without switch_user' => [
            'impersonating' => true,
            'switchUserConfiguration' => null,
        ];
    }

    /**
     * @param array{parameter: string, role: string}|null $switchUserConfiguration
     */
    #[DataProvider('provideCasesWithoutExitPath')]
    public function testGetExitPathReturnsNull(
        bool $impersonating,
        ?array $switchUserConfiguration
    ): void {
        $resolver = $this->createResolver(
            $impersonating ? $this->createSwitchUserToken() : $this->createToken(),
            $switchUserConfiguration,
        );

        self::assertNull($resolver->getExitPath());
    }

    /**
     * @param array{parameter: string, role: string}|null $switchUserConfiguration
     */
    private function createResolver(
        TokenInterface $token,
        ?array $switchUserConfiguration,
        ?User $grantedTarget = null,
        bool $withMainRequest = true
    ): ImpersonationPathResolver {
        $request = new Request();
        $requestStack = new RequestStack();
        if ($withMainRequest) {
            $requestStack->push($request);
        }

        $security = self::createStub(Security::class);
        $security->method('getToken')->willReturn($token);
        $security->method('getFirewallConfig')->willReturnCallback(
            static fn (Request $firewallRequest): ?FirewallConfig => $firewallRequest === $request
                ? new FirewallConfig(self::FIREWALL_NAME, 'security.user_checker', switchUser: $switchUserConfiguration)
                : null,
        );
        $security->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute, mixed $subject = null): bool => $grantedTarget !== null
                && $attribute === self::IMPERSONATION_ROLE
                && $subject === $grantedTarget,
        );

        $impersonateUrlGenerator = self::createStub(ImpersonateUrlGenerator::class);
        $impersonateUrlGenerator->method('generateImpersonationPath')->willReturnCallback(
            static fn (string $identifier): string => '/?_switch_user=' . $identifier,
        );
        $impersonateUrlGenerator->method('generateExitPath')->willReturnCallback(
            static fn (?string $targetUri = null): string => $targetUri . '?_switch_user=_exit',
        );

        return new ImpersonationPathResolver($security, $requestStack, $impersonateUrlGenerator);
    }

    private function createToken(): UsernamePasswordToken
    {
        return new UsernamePasswordToken(new InMemoryUser('admin', null), self::FIREWALL_NAME);
    }

    private function createSwitchUserToken(): SwitchUserToken
    {
        return new SwitchUserToken(
            new InMemoryUser('jane', null),
            self::FIREWALL_NAME,
            [],
            $this->createToken(),
            self::ORIGINATED_FROM_URI,
        );
    }
}
