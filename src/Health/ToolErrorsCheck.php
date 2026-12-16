<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthResult;

/**
 * Do the MCP tools fail? Counts the tool calls of the log that ended in an error over the last 24 hours: one aggregate
 * query on the created_at index, no entity loaded. The summary gives counts only, never a customer, an argument or
 * an exception message. Loaded only when the health plugin is installed: this class implements its interface.
 */
final readonly class ToolErrorsCheck implements HealthCheckInterface
{
    public function __construct(
        private ToolCallCounterInterface $counter,
        private ClockInterface $clock,
    ) {
    }

    public function identifier(): string
    {
        return 'mcp.tool_errors';
    }

    public function category(): HealthCategory
    {
        return HealthCategory::Plugins;
    }

    public function run(): HealthResult
    {
        $this->counter->since($this->clock->now());

        return HealthResult::ok(new TranslatableMessage('tmonier_b2b_mcp.health.tool_errors.ok'));
    }
}
