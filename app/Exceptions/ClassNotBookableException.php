<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a gym class cannot be booked (cancelled, completed, or in the past). */
class ClassNotBookableException extends RuntimeException
{
    public function __construct(string $reason)
    {
        parent::__construct("This class cannot be booked: {$reason}");
    }
}
