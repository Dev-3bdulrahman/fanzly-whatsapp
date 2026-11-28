<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base exception for all Fanzly SDK errors.
 */
class FanzlyException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $responseData
     */
    public function __construct(
        string $message,
        private readonly int $statusCode = 0,
        private readonly array $responseData = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getResponseData(): array
    {
        return $this->responseData;
    }
}

