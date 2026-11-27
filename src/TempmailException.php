<?php

namespace TempmailNl;

use RuntimeException;

class TempmailException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null, public readonly mixed $body = null)
    {
        parent::__construct($message, $status ?? 0);
    }
}
