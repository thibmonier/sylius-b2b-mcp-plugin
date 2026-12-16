<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Tmonier\SyliusB2bMcpPlugin\DependencyInjection\TmonierSyliusB2bMcpExtension;
use Tmonier\SyliusB2bMcpPlugin\TmonierSyliusB2bMcpPlugin;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;

/**
 * A shop that installed the plugin and not the health plugin: the extension loads, no probe is registered, and no class of
 * the health plugin is needed. The interface check is injected, the health plugin being installed here for the tests.
 */
final class WithoutHealthPluginTest extends TestCase
{
    private const PROBE = 'tmonier_b2b_mcp.health.tool_errors';

    public function testTheExtensionLoadsWithoutAnyProbe(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => false);

        self::assertTrue($container->hasDefinition('tmonier_b2b_mcp.mcp.tool_runner'), 'The services of the plugin are loaded.');
        self::assertFalse($container->hasDefinition(self::PROBE));
    }

    public function testNoServiceOfTheHealthNamespaceIsRegisteredWithoutTheHealthPlugin(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => false);

        $classes = array_map(static fn (Definition $definition): ?string => $definition->getClass(), $container->getDefinitions());
        self::assertSame([], array_values(array_filter($classes, static fn (?string $class): bool => null !== $class && str_contains($class, '\\Health\\'))));
    }

    public function testTheProbeIsAutoconfiguredWhenTheHealthPluginIsInstalled(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => HealthCheckInterface::class === $interface);

        self::assertTrue($container->hasDefinition(self::PROBE));
        self::assertTrue($container->getDefinition(self::PROBE)->isAutoconfigured());
    }

    public function testTheBundleHandsTheCheckToItsExtension(): void
    {
        $asked = [];
        $bundle = new TmonierSyliusB2bMcpPlugin(static function (string $interface) use (&$asked): bool {
            $asked[] = $interface;

            return false;
        });
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.debug', false);
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $container->registerExtension($extension);
        $extension->load([], $container);

        self::assertSame([HealthCheckInterface::class], $asked);
    }

    /**
     * @param \Closure(string): bool $interfaceExists
     */
    private function loaded(\Closure $interfaceExists): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.debug', false);
        (new TmonierSyliusB2bMcpExtension($interfaceExists))->load([], $container);

        return $container;
    }
}
