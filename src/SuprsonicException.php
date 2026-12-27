<?php

declare(strict_types=1);

namespace Suprsonic;

use RuntimeException;

final class SuprsonicException extends RuntimeException
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly array $payload = [],
    ) {
        parent::__construct($message, $statusCode);
    }
}
