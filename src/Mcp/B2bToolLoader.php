<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Mcp;

use Mcp\Capability\Registry\Loader\LoaderInterface;
use Mcp\Capability\RegistryInterface;

/**
 * Registers the enabled B2B tools on the servers of symfony/mcp-bundle (the extension point used
 * by sylius/mcp-server-plugin itself). Tools whose plugin is not installed are not defined in the
 * container, hence never listed. The handler is the tool service itself: the bundle only hands
 * the services matching a server's "registry" patterns to the SDK, not these.
 */
final readonly class B2bToolLoader implements LoaderInterface
{
    /** @param iterable<B2bToolInterface> $tools */
    public function __construct(private iterable $tools)
    {
    }

    public function load(RegistryInterface $registry): void
    {
        foreach ($this->tools as $tool) {
            $registry->registerTool($tool::getDefinition(), [$tool, '__invoke']);
        }
    }
}
