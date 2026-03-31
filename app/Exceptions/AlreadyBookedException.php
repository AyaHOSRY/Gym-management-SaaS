<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a user tries to book a class they already have an active booking for. */
class AlreadyBookedException extends RuntimeException
{
    public function __construct(string $className)
    {
        parent::__construct("You already have an active booking for \"{$className}\".");
    }
}
