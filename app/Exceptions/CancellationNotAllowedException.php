<?php

namespace App\Exceptions;

use RuntimeException;

class CancellationNotAllowedException extends RuntimeException
{
    public static function status(): self
    {
        return new self('This appointment can no longer be cancelled.');
    }

    public static function cutoff(int $hours): self
    {
        return new self("Free cancellation closed {$hours} hours before the appointment.");
    }
}
