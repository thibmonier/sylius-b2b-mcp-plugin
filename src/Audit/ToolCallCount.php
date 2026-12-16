<?php

declare(strict_types=1);

namespace Tmonier\SyliusB2bMcpPlugin\Audit;

/** Calls of the tool call log over a window: all of them, and those that ended in an error. */
final readonly class ToolCallCount
{
    public function __construct(
        public int $total,
        public int $errors,
    ) {
    }
}
