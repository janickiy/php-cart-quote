<?php

declare(strict_types=1);

namespace Shop\Modules\Api\Controllers;

use DateTimeImmutable;
use RuntimeException;
use Shop\Application\CartQuoteService;
use Shop\Application\QuoteRequest;
use Shop\Application\RequestException;
use Shop\Modules\Api\HttpError;
use Shop\Modules\Api\JsonController;
use Yii;

final class CartController extends JsonController
{
    private const MAX_BODY_BYTES = 16_384;

    /**
     * Инициализирует контроллер корзины и подключает сервис расчёта.
     *
     * @param string $id Идентификатор контроллера внутри модуля API.
     * @param \yii\base\Module $module Модуль Yii, которому принадлежит контроллер.
     * @param CartQuoteService $service Сервис расчёта цен, скидок, доставки и платежей.
     * @param array<string, mixed> $config Начальные значения свойств контроллера.
     */
    public function __construct($id, $module, private readonly CartQuoteService $service, $config = [])
    {
        parent::__construct($id, $module, $config);
    }

    /**
     * Разрешает расчёт корзины только по POST.
     *
     * @return array<string, list<string>> Допустимые HTTP-методы для каждого действия.
     */
    protected function verbs(): array
    {
        return ['quote' => ['POST']];
    }

    /**
     * Проверяет тип и размер тела запроса, затем рассчитывает корзину на текущую дату.
     * Из JSON читает товары и их количество (items), признак регистрации (registered),
     * способ доставки (delivery) и промокод (promoCode).
     *
     * @return array<string, mixed> Цены по строкам, скидки, подарок, доставка, итог и платежи продавцам.
     * @throws HttpError Если формат, размер или содержимое запроса не соответствуют требованиям API.
     * @throws RuntimeException Если не удалось прочитать тело запроса.
     */
    public function actionQuote(): array
    {
        $contentType = strtolower(trim(explode(';', Yii::$app->request->getContentType() ?? '', 2)[0]));
        if ($contentType !== 'application/json') {
            throw new HttpError(415, 'unsupported_media_type', 'Укажите Content-Type: application/json.');
        }

        $body = @file_get_contents('php://input', false, null, 0, self::MAX_BODY_BYTES + 1);
        if ($body === false) {
            throw new RuntimeException('Request body could not be read.');
        }
        if (strlen($body) > self::MAX_BODY_BYTES) {
            throw new HttpError(413, 'request_too_large', 'Размер запроса превышает 16 КиБ.');
        }

        try {
            return $this->service->quote(QuoteRequest::fromJson($body), new DateTimeImmutable());
        } catch (RequestException $exception) {
            $status = $exception->errorCode === 'invalid_json' ? 400 : 422;
            throw new HttpError($status, $exception->errorCode, $exception->getMessage(), $exception);
        }
    }
}
