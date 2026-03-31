<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a gym class has no available spots left. */
class ClassFullException extends RuntimeException
{
    public function __construct(string $className)
    {
        parent::__construct("No available slots for \"{$className}\". The class is fully booked.");
    }
}
