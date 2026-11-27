<?php

namespace App\Exceptions;

use RuntimeException;

class SlotUnavailableException extends RuntimeException
{
    public static function make(): self
    {
        return new self('That slot was just taken. Please choose another time.');
    }
}
