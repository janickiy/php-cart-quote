<?php

declare(strict_types=1);

namespace Shop\Modules\Api;

use Exception;
use yii\web\HttpException;

final class HttpError extends HttpException
{
    public function __construct(int $status, public readonly string $errorCode, string $message, ?Exception $previous = null)
    {
        parent::__construct($status, $message, 0, $previous);
    }
}
