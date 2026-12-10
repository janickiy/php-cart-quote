<?php

declare(strict_types=1);

namespace Shop\Modules\Api;

use Yii;
use yii\base\Event;
use yii\web\Response;

final class ErrorResponse
{
    public static function beforeSend(Event $event): void
    {
        /** @var Response $response */
        $response = $event->sender;
        if (!$response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        $exception = Yii::$app->getErrorHandler()->exception;
        if ($exception === null) {
            return;
        }

        [$code, $message] = match (true) {
            $exception instanceof HttpError => [$exception->errorCode, $exception->getMessage()],
            $response->statusCode === 404 => ['not_found', 'Маршрут не найден.'],
            $response->statusCode === 405 => ['method_not_allowed', 'Метод не поддерживается для этого маршрута.'],
            default => ['internal_error', 'Не удалось обработать запрос.'],
        };

        $response->format = Response::FORMAT_JSON;
        $response->data = ['error' => ['code' => $code, 'message' => $message]];
    }
}
