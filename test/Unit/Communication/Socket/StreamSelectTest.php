<?php

namespace Aternos\Taskmaster\Test\Unit\Communication\Socket;

use Aternos\Taskmaster\Communication\Socket\StreamSelect;
use PHPUnit\Framework\TestCase;

class StreamSelectTest extends TestCase
{
    public function testOtherWarningsGoToTheCurrentErrorHandler(): void
    {
        $warnings = [];
        $handler = function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        };
        set_error_handler($handler);

        try {
            // Memory streams can't be selected, stream_select() warns about them
            StreamSelect::waitForNewData([fopen("php://memory", "r+")], 0);
        } catch (\ValueError) {
            // Without any selectable stream stream_select() also throws
        } finally {
            $current = set_error_handler(null);
            restore_error_handler();
            restore_error_handler();
        }

        $this->assertCount(1, $warnings);
        $this->assertStringContainsString("Cannot represent a stream of type MEMORY", $warnings[0]);
        $this->assertSame($handler, $current);
    }
}
