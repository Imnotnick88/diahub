<?php

namespace App\Services;

use RuntimeException;

/** A Personal Practice Plan could not be built from the request. */
class PracticePlanException extends RuntimeException
{
    public function __construct(private readonly string $userMessage)
    {
        parent::__construct($userMessage);
    }

    /** The sentence that may safely be shown to the user. */
    public function userMessage(): string
    {
        return $this->userMessage;
    }
}
