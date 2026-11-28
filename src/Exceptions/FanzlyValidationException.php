<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Exceptions;

/**
 * Thrown when Fanzly returns validation errors (HTTP 422) or invalid input.
 */
class FanzlyValidationException extends FanzlyException
{
    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $responseData
     */
    public function __construct(
        string $message,
        private readonly array $errors = [],
        int $statusCode = 422,
        array $responseData = [],
    ) {
        parent::__construct($message, $statusCode, $responseData);
    }

    /**
     * @return array<string, mixed>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}

