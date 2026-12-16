<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Audit;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Tmonier\SyliusB2bMcpPlugin\Entity\ToolCallInterface;

final readonly class DbalToolCallCounter implements ToolCallCounterInterface
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function since(\DateTimeImmutable $since): ToolCallCount
    {
        $row = $this->connection->fetchNumeric(
            'SELECT COUNT(*), COALESCE(SUM(CASE WHEN outcome = ? THEN 1 ELSE 0 END), 0) FROM tmonier_b2b_mcp_tool_call WHERE created_at >= ?',
            [ToolCallInterface::OUTCOME_ERROR, $since],
            [Types::STRING, Types::DATETIME_IMMUTABLE],
        );

        return false === $row ? new ToolCallCount(0, 0) : new ToolCallCount($this->integer($row[0]), $this->integer($row[1]));
    }

    /** The driver gives an int or a numeric string, according to the platform. */
    private function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
