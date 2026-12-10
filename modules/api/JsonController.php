<?php

declare(strict_types=1);

namespace Shop\Modules\Api;

use yii\rest\Controller;

abstract class JsonController extends Controller
{
    /**
     * Отключает выбор формата ответа по заголовку Accept и ограничение частоты запросов.
     * Формат JSON задан в конфигурации приложения.
     *
     * @return array<string, mixed> Настройки остальных фильтров REST-контроллера Yii.
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator'], $behaviors['rateLimiter']);

        return $behaviors;
    }
}
