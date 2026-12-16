<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthActionLink;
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
    private const COUNT_LIMIT = 500;

    private const CRITICAL_AT = 20;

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
        $count = $this->counter->since($this->clock->now()->modify('-24 hours'));
        if (0 === $count->errors) {
            return HealthResult::ok(new TranslatableMessage('tmonier_b2b_mcp.health.tool_errors.ok', ['%total%' => $this->capped($count->total)]));
        }

        $summary = new TranslatableMessage('tmonier_b2b_mcp.health.tool_errors.errors', ['%errors%' => $this->capped($count->errors), '%total%' => $this->capped($count->total)]);
        $action = new HealthActionLink('tmonier_b2b_mcp_admin_tool_call_index');
        // A quarter of the calls or more, however few: integer arithmetic, no rounding at the border.
        $critical = $count->errors >= self::CRITICAL_AT || $count->errors * 4 >= $count->total;

        return $critical ? HealthResult::critical($summary, action: $action) : HealthResult::warning($summary, action: $action);
    }

    private function capped(int $count): string
    {
        return $count > self::COUNT_LIMIT ? self::COUNT_LIMIT . '+' : (string) $count;
    }
}
