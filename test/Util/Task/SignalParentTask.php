<?php

namespace Aternos\Taskmaster\Test\Util\Task;

use Aternos\Taskmaster\Task\OnChild;
use Aternos\Taskmaster\Task\Task;

/**
 * Sends signals to a process while it waits for this task
 */
class SignalParentTask extends Task
{
    public function __construct(#[OnChild] protected int $pid, #[OnChild] protected int $signals = 500)
    {
    }

    #[OnChild]
    public function run(): void
    {
        for ($i = 0; $i < $this->signals; $i++) {
            posix_kill($this->pid, SIGUSR1);
            usleep(200);
        }
    }
}
