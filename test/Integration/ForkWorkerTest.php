<?php

namespace Aternos\Taskmaster\Test\Integration;

use Aternos\Taskmaster\Environment\Fork\ForkWorker;
use Aternos\Taskmaster\Test\Util\Task\SignalParentTask;
use Aternos\Taskmaster\Worker\WorkerInterface;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension("pcntl")]
class ForkWorkerTest extends ExitableAsyncWorkerTestCase
{
    protected function createWorker(): WorkerInterface
    {
        return new ForkWorker();
    }

    #[RequiresPhpExtension("posix")]
    public function testSignalsDuringWaitCauseNoWarnings(): void
    {
        $signals = 0;
        $warnings = [];
        $errorReporting = error_reporting(E_ALL);
        $asyncSignals = pcntl_async_signals(true);
        pcntl_signal(SIGUSR1, function () use (&$signals) {
            $signals++;
        });
        set_error_handler(function (int $level, string $message) use (&$warnings): bool {
            if (error_reporting() & $level) {
                $warnings[] = $message;
            }
            return true;
        });

        try {
            $task = new SignalParentTask(getmypid());
            $this->taskmaster->runTask($task);
            $this->taskmaster->wait();
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
            pcntl_signal(SIGUSR1, SIG_DFL);
            pcntl_async_signals($asyncSignals);
        }

        $this->assertNull($task->getError());
        $this->assertGreaterThan(0, $signals);
        $this->assertSame([], array_unique($warnings));
    }
}
