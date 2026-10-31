<?php

namespace App\Services;

use RuntimeException;

/** A request to Gemini did not produce an answer. */
class GeminiException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $userMessage = 'The assistant could not be reached just now. Please try again in a moment.',
    ) {
        parent::__construct($message);
    }

    /** The sentence that may safely be shown to the user. */
    public function userMessage(): string
    {
        return $this->userMessage;
    }

    public static function notConfigured(): self
    {
        return new self(
            'GEMINI_API_KEY is not set, so no request was attempted.',
            'The assistant is not configured yet. An administrator needs to add a Gemini API key.'
        );
    }
}
