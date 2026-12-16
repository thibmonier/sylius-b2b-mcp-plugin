<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckReport;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

/**
 * The probe as the health page runs it: through the runner of the health plugin, against the test application.
 */
final class HealthProbeTest extends KernelTestCase
{
    use ToolCallLogTestTrait;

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

    public function testTheProbeIsOkWhenNoToolFails(): void
    {
        $this->log('success', $this->ago('-1 hour'), 20);
        $this->log('refused', $this->ago('-1 hour'), 5);

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testOneFailedCallOfAThousandMakesTheProbeWarn(): void
    {
        $this->log('error', $this->ago('-1 hour'));
        $this->log('success', $this->ago('-1 hour'), 999);

        self::assertSame(HealthStatus::Warning, $this->probeStatus());
    }

    public function testNineteenFailedCallsOfAThousandMakeTheProbeWarn(): void
    {
        $this->log('error', $this->ago('-1 hour'), 19);
        $this->log('success', $this->ago('-1 hour'), 981);

        self::assertSame(HealthStatus::Warning, $this->probeStatus());
    }

    public function testTwentyFailedCallsMakeTheProbeCritical(): void
    {
        $this->log('error', $this->ago('-1 hour'), 20);
        $this->log('success', $this->ago('-1 hour'), 980);

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    public function testOneFailedCallOfFourMakesTheProbeCritical(): void
    {
        $this->log('error', $this->ago('-1 hour'));
        $this->log('success', $this->ago('-1 hour'), 3);

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    public function testFailedCallsOlderThanADayAreForgotten(): void
    {
        $this->log('error', $this->ago('-25 hours'), 30);

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    private function ago(string $modifier): string
    {
        return (new \DateTimeImmutable($modifier))->format('Y-m-d H:i:s');
    }

    private function probeStatus(): ?HealthStatus
    {
        $runner = self::getContainer()->get('tmonier_sylius_platform_health.runner');
        self::assertInstanceOf(HealthCheckRunner::class, $runner);

        foreach ($runner->run() as $report) {
            self::assertInstanceOf(HealthCheckReport::class, $report);
            if ('mcp.tool_errors' === $report->identifier) {
                return $report->result->status;
            }
        }

        return null;
    }
}
