<?php

namespace App\Exceptions;

use App\Enums\AppointmentStatus;
use RuntimeException;

class InvalidTransitionException extends RuntimeException
{
    public static function from(AppointmentStatus $from, AppointmentStatus $to): self
    {
        return new self("An appointment cannot move from {$from->label()} to {$to->label()}.");
    }
}
