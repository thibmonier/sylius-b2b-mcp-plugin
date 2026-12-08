<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Mcp;

use Mcp\Capability\Registry\PromptReference;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Capability\Registry\ResourceTemplateReference;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Capability\RegistryInterface;
use Mcp\Schema\Page;
use Mcp\Schema\Prompt;
use Mcp\Schema\ResourceDefinition;
use Mcp\Schema\ResourceTemplate;
use Mcp\Schema\Tool;

/**
 * Decorates the registry of the "sylius_shop" MCP server to leave out the tools of
 * sylius/mcp-server-plugin listed in "hidden_official_tools" (by default its guest cart and
 * checkout tools: the B2B tools hand the checkout over to the shop instead).
 */
final readonly class HiddenToolsRegistry implements RegistryInterface
{
    /** @param list<string> $hiddenTools */
    public function __construct(
        private RegistryInterface $registry,
        private array $hiddenTools,
    ) {
    }

    public function registerTool(Tool $tool, callable|array|string $handler): ToolReference
    {
        if (\in_array($tool->name, $this->hiddenTools, true)) {
            return new ToolReference($tool, $handler);
        }

        return $this->registry->registerTool($tool, $handler);
    }

    public function registerResource(ResourceDefinition $resource, callable|array|string $handler): ResourceReference
    {
        return $this->registry->registerResource($resource, $handler);
    }

    public function registerResourceTemplate(ResourceTemplate $template, callable|array|string $handler, array $completionProviders = []): ResourceTemplateReference
    {
        return $this->registry->registerResourceTemplate($template, $handler, $completionProviders);
    }

    public function registerPrompt(Prompt $prompt, callable|array|string $handler, array $completionProviders = []): PromptReference
    {
        return $this->registry->registerPrompt($prompt, $handler, $completionProviders);
    }

    public function unregisterTool(string $name): void
    {
        $this->registry->unregisterTool($name);
    }

    public function unregisterResource(string $uri): void
    {
        $this->registry->unregisterResource($uri);
    }

    public function unregisterResourceTemplate(string $uriTemplate): void
    {
        $this->registry->unregisterResourceTemplate($uriTemplate);
    }

    public function unregisterPrompt(string $name): void
    {
        $this->registry->unregisterPrompt($name);
    }

    public function publishesListChanges(): bool
    {
        return $this->registry->publishesListChanges();
    }

    public function hasTool(string $name): bool
    {
        return $this->registry->hasTool($name);
    }

    public function hasResource(string $uri): bool
    {
        return $this->registry->hasResource($uri);
    }

    public function hasResourceTemplate(string $uriTemplate): bool
    {
        return $this->registry->hasResourceTemplate($uriTemplate);
    }

    public function hasPrompt(string $name): bool
    {
        return $this->registry->hasPrompt($name);
    }

    public function hasTools(): bool
    {
        return $this->registry->hasTools();
    }

    public function getTools(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getTools($limit, $cursor);
    }

    public function getTool(string $name): ToolReference
    {
        return $this->registry->getTool($name);
    }

    public function hasResources(): bool
    {
        return $this->registry->hasResources();
    }

    public function getResources(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getResources($limit, $cursor);
    }

    public function getResource(string $uri, bool $includeTemplates = true): ResourceReference|ResourceTemplateReference
    {
        return $this->registry->getResource($uri, $includeTemplates);
    }

    public function hasResourceTemplates(): bool
    {
        return $this->registry->hasResourceTemplates();
    }

    public function getResourceTemplates(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getResourceTemplates($limit, $cursor);
    }

    public function getResourceTemplate(string $uriTemplate): ResourceTemplateReference
    {
        return $this->registry->getResourceTemplate($uriTemplate);
    }

    public function hasPrompts(): bool
    {
        return $this->registry->hasPrompts();
    }

    public function getPrompts(?int $limit = null, ?string $cursor = null): Page
    {
        return $this->registry->getPrompts($limit, $cursor);
    }

    public function getPrompt(string $name): PromptReference
    {
        return $this->registry->getPrompt($name);
    }
}
