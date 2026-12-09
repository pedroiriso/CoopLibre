<?php

namespace App\Import;

use RuntimeException;
use Throwable;

final class FirebirdImportException extends RuntimeException
{
    /** @param array<int, ImportReport> $reports */
    public function __construct(string $message, public readonly array $reports, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
