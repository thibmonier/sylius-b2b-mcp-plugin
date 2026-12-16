<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCount;
use Tmonier\SyliusB2bMcpPlugin\Audit\ToolCallCounterInterface;

/**
 * The aggregate query behind the probe, against the real schema: one read on the created_at index, no entity loaded.
 */
final class ToolCallCounterQueryTest extends KernelTestCase
{
    use ToolCallLogTestTrait;

    private const SINCE = '2026-12-14 12:00:00';

    protected function setUp(): void
    {
        self::bootKernel();
        $this->emptyTheLogInATransaction();
    }

    protected function tearDown(): void
    {
        $this->rollBackTheLog();
        parent::tearDown();
    }

    public function testAnEmptyLogCountsNothing(): void
    {
        self::assertEquals(new ToolCallCount(0, 0), $this->counts());
    }

    public function testOnlyTheErrorOutcomeIsAFailure(): void
    {
        $this->log('success', '2026-12-15 08:00:00');
        $this->log('refused', '2026-12-15 08:00:00');
        $this->log('replayed', '2026-12-15 08:00:00');
        $this->log('error', '2026-12-15 08:00:00', 2);

        self::assertEquals(new ToolCallCount(5, 2), $this->counts());
    }

    public function testACallOfExactlyTwentyFourHoursCounts(): void
    {
        $this->log('error', self::SINCE);

        self::assertEquals(new ToolCallCount(1, 1), $this->counts());
    }

    public function testACallOfTwentyFourHoursAndOneSecondDoesNotCount(): void
    {
        $this->log('error', '2026-12-14 11:59:59');

        self::assertEquals(new ToolCallCount(0, 0), $this->counts());
    }

    public function testEveryCallOfTheWindowIsCounted(): void
    {
        $this->log('error', '2026-12-14 12:00:01', 7);
        $this->log('success', '2026-12-15 11:59:59', 13);

        self::assertEquals(new ToolCallCount(20, 7), $this->counts());
    }

    private function counts(): ToolCallCount
    {
        $counter = self::getContainer()->get('tmonier_b2b_mcp.audit.tool_call_counter');
        self::assertInstanceOf(ToolCallCounterInterface::class, $counter);

        return $counter->since(new \DateTimeImmutable(self::SINCE));
    }
}
