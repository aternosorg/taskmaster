<?php

namespace Aternos\Taskmaster\Communication\Socket;

/**
 * Class StreamSelect
 *
 * Waits for new data on streams using {@link stream_select()}
 *
 * @package Aternos\Taskmaster\Communication\Socket
 */
class StreamSelect
{
    /**
     * Start of the warning when a signal interrupts the wait, 4 is EINTR
     *
     * The text after the error number depends on the locale.
     */
    protected const string INTERRUPTED_WARNING = "stream_select(): Unable to select [4]:";

    /**
     * Wait until one of the streams has new data, the time is over or a signal interrupts the wait
     *
     * An interrupted wait just ends early, so its warning is ignored. All other warnings
     * go to the current error handler.
     *
     * @param resource[] $streams
     * @param int $microseconds
     * @return void
     */
    public static function waitForNewData(array $streams, int $microseconds): void
    {
        $previous = null;
        $previous = set_error_handler(static function (int $level, string $message, string $file, int $line) use (&$previous): bool {
            if (str_starts_with($message, static::INTERRUPTED_WARNING)) {
                return true;
            }
            return $previous !== null && $previous($level, $message, $file, $line) !== false;
        });
        try {
            stream_select($streams, $write, $except, 0, $microseconds);
        } finally {
            restore_error_handler();
        }
    }
}
