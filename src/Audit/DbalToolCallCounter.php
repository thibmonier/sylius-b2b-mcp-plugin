<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Audit;

use Doctrine\DBAL\Connection;

final readonly class DbalToolCallCounter implements ToolCallCounterInterface
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function since(\DateTimeImmutable $since): ToolCallCount
    {
        $this->connection->isConnected();

        return new ToolCallCount(0, 0);
    }
}
