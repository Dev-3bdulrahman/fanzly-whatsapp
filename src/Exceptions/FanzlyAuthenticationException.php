<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Exceptions;

/**
 * Thrown when the Fanzly API rejects the provided API token (HTTP 401/403).
 */
class FanzlyAuthenticationException extends FanzlyException
{
}

