<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Functional\Health;

use Doctrine\DBAL\Connection;

/**
 * Rows of the tool call log written with plain SQL, in a transaction rolled back after each test. The ids are explicit
 * (no reliance on a sequence or an auto increment): the same statements run on MySQL, MariaDB and PostgreSQL.
 */
trait ToolCallLogTestTrait
{
    private int $nextToolCallId = 900000;

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('database_connection');
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }

    private function emptyTheLogInATransaction(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement('DELETE FROM tmonier_b2b_mcp_tool_call');
    }

    private function rollBackTheLog(): void
    {
        while ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
    }

    private function log(string $outcome, string $createdAt, int $times = 1): void
    {
        for ($i = 0; $i < $times; ++$i) {
            $this->connection()->executeStatement(
                'INSERT INTO tmonier_b2b_mcp_tool_call (id, tool, arguments, outcome, duration_ms, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [++$this->nextToolCallId, 'list_my_orders', '{}', $outcome, 12, $createdAt],
            );
        }
    }
}
