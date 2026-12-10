<?php

declare(strict_types=1);

namespace Shop\Application;

use RuntimeException;

final class RequestException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
