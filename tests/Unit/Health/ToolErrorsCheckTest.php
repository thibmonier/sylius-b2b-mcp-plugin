<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Unit\Health;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCount;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCounterInterface;
use Tmonier\SyliusB2bMcpPlugin\Health\ToolErrorsCheck;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

final class ToolErrorsCheckTest extends TestCase
{
    /**
     * One row per row of the table of cases of US-305 (tool calls in error over the last 24 hours).
     *
     * @return iterable<string, array{int, int, HealthStatus}>
     */
    public static function counts(): iterable
    {
        yield 'no call' => [0, 0, HealthStatus::Ok];
        yield '0 error of 1000' => [1000, 0, HealthStatus::Ok];
        yield '1 error of 1000' => [1000, 1, HealthStatus::Warning];
        yield '19 errors of 1000' => [1000, 19, HealthStatus::Warning];
        yield '20 errors of 1000' => [1000, 20, HealthStatus::Critical];
        yield '1 error of 4 (25 %)' => [4, 1, HealthStatus::Critical];
        yield '1 error of 5 (20 %)' => [5, 1, HealthStatus::Warning];
        yield '19 errors of 76 (25 %)' => [76, 19, HealthStatus::Critical];
        yield '19 errors of 77 (24.7 %)' => [77, 19, HealthStatus::Warning];
        yield '1 error of 1 (100 %)' => [1, 1, HealthStatus::Critical];
    }

    #[DataProvider('counts')]
    public function testTheStatusFollowsTheCountAndTheRateOfFailedCalls(int $total, int $errors, HealthStatus $expected): void
    {
        self::assertSame($expected, $this->check($total, $errors)->run()->status);
    }

    public function testTheSummaryGivesTheCountsAndNothingElse(): void
    {
        $summary = $this->check(100, 12)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_b2b_mcp.health.tool_errors.errors', $summary->getMessage());
        self::assertSame(['%errors%' => '12', '%total%' => '100'], $summary->getParameters());
    }

    public function testAHealthySummaryGivesTheCountOfCallsToo(): void
    {
        $summary = $this->check(100, 0)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_b2b_mcp.health.tool_errors.ok', $summary->getMessage());
        self::assertSame(['%total%' => '100'], $summary->getParameters());
    }

    public function testBeyondFiveHundredTheSummarySaysMoreThanFiveHundred(): void
    {
        $summary = $this->check(900, 501)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame(['%errors%' => '500+', '%total%' => '500+'], $summary->getParameters());
    }

    public function testFiveHundredFailedCallsAreCountedExactly(): void
    {
        $summary = $this->check(500, 500)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame(['%errors%' => '500', '%total%' => '500'], $summary->getParameters());
    }

    public function testTheWindowIsTheLast24Hours(): void
    {
        $counter = $this->createMock(ToolCallCounterInterface::class);
        $counter->expects(self::once())->method('since')
            ->with(new \DateTimeImmutable('2026-12-14 12:00:00'))
            ->willReturn(new ToolCallCount(0, 0));

        (new ToolErrorsCheck($counter, new MockClock('2026-12-15 12:00:00')))->run();
    }

    public function testAFailedCallsResultLinksToTheToolCallLog(): void
    {
        $result = $this->check(100, 1)->run();

        self::assertNotNull($result->action);
        self::assertSame('tmonier_b2b_mcp_admin_tool_call_index', $result->action->route);
    }

    public function testAHealthyResultHasNoLink(): void
    {
        self::assertNull($this->check(100, 0)->run()->action);
    }

    public function testTheProbeBelongsToThePluginsCategoryWithAFixedIdentifier(): void
    {
        $check = $this->check(0, 0);

        self::assertSame('mcp.tool_errors', $check->identifier());
        self::assertSame(HealthCategory::Plugins, $check->category());
    }

    public function testAFailingQueryMakesTheProbeUnknownWithoutTheCause(): void
    {
        $counter = $this->createStub(ToolCallCounterInterface::class);
        $counter->method('since')->willThrowException(new \RuntimeException('Connection refused to db.internal:3306'));

        $reports = (new HealthCheckRunner([new ToolErrorsCheck($counter, new MockClock('2026-12-15 12:00:00'))], new NullLogger()))->run();

        self::assertSame(HealthStatus::Unknown, $reports[0]->result->status);
    }

    private function check(int $total, int $errors): ToolErrorsCheck
    {
        $counter = $this->createStub(ToolCallCounterInterface::class);
        $counter->method('since')->willReturn(new ToolCallCount($total, $errors));

        return new ToolErrorsCheck($counter, new MockClock('2026-12-15 12:00:00'));
    }
}
