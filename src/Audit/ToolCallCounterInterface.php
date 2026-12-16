<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Audit;

interface ToolCallCounterInterface
{
    /** Counts the calls logged at or after the given instant. */
    public function since(\DateTimeImmutable $since): ToolCallCount;
}
