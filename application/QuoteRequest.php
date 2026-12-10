<?php

declare(strict_types=1);

namespace Shop\Application;

use JsonException;
use stdClass;

final readonly class QuoteRequest
{
    private const MAX_LINES = 100;
    private const MAX_QUANTITY = 999;

    /**
     * Сохраняет проверенные данные запроса для расчёта корзины.
     *
     * @param array<string, int> $items Суммарное количество каждого товара по его идентификатору.
     * @param bool $registered Признак регистрации покупателя, от которого зависит скидка.
     * @param 'standard'|'express' $delivery Выбранный способ доставки.
     * @param string|null $promoCode Промокод в верхнем регистре или null, если код не указан.
     */
    private function __construct(
        public array $items,
        public bool $registered,
        public string $delivery,
        public ?string $promoCode,
    ) {
    }

    /**
     * Разбирает JSON, проверяет поля корзины и подставляет значения по умолчанию
     * для пропущенных параметров регистрации, доставки и промокода.
     *
     * @param string $body Тело запроса с обязательным списком товаров items.
     * @return self Запрос с объединёнными товарными строками и нормализованным промокодом.
     * @throws RequestException Если JSON не удалось разобрать или поля запроса некорректны.
     */
    public static function fromJson(string $body): self
    {
        try {
            $data = json_decode($body, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RequestException('invalid_json', 'Тело запроса должно содержать корректный JSON.');
        }

        if (!$data instanceof stdClass) {
            throw new RequestException('invalid_request', 'Запрос должен быть JSON-объектом.');
        }

        $data = (array) $data + ['registered' => false, 'delivery' => 'standard', 'promoCode' => null];
        if (!is_bool($data['registered'])) {
            throw new RequestException('invalid_request', 'Поле registered должно быть логическим.');
        }
        if (!in_array($data['delivery'], ['standard', 'express'], true)) {
            throw new RequestException('invalid_request', 'Для delivery допустимы standard и express.');
        }

        return new self(
            self::readItems($data['items'] ?? null),
            $data['registered'],
            $data['delivery'],
            self::readPromoCode($data['promoCode']),
        );
    }

    /**
     * Проверяет строки корзины и суммирует количество товара в повторяющихся строках.
     *
     * @param mixed $value Значение поля items из JSON. В каждой строке ожидаются productId и quantity.
     * @return array<string, int> Количество по идентификатору товара в порядке первого появления в корзине.
     * @throws RequestException Если нарушены требования к списку, идентификатору или количеству товара.
     */
    private static function readItems(mixed $value): array
    {
        if (!is_array($value) || $value === [] || count($value) > self::MAX_LINES) {
            throw new RequestException('invalid_request', 'В items должно быть от 1 до 100 строк.');
        }

        $items = [];
        foreach ($value as $index => $line) {
            $productId = $line->productId ?? null;
            $quantity = $line->quantity ?? null;
            if (!is_string($productId) || !preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $productId)) {
                throw new RequestException('invalid_request', "Некорректный productId в items[$index].");
            }
            if (!is_int($quantity) || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
                throw new RequestException('invalid_request', "В items[$index] quantity должно быть целым числом от 1 до 999.");
            }

            $items[$productId] = ($items[$productId] ?? 0) + $quantity;
            if ($items[$productId] > self::MAX_QUANTITY) {
                throw new RequestException('invalid_request', 'Количество одного товара не может превышать 999.');
            }
        }

        return $items;
    }

    /**
     * Удаляет пробелы, табуляцию и переводы строк по краям промокода,
     * переводит буквы в верхний регистр и проверяет формат кода.
     *
     * @param mixed $value Значение поля promoCode из JSON или null при отсутствии поля.
     * @return string|null Нормализованный код или null для пустого либо отсутствующего кода.
     * @throws RequestException Если тип, длина или набор символов промокода недопустимы.
     */
    private static function readPromoCode(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new RequestException('invalid_request', 'Поле promoCode должно быть строкой или null.');
        }

        $code = strtoupper(trim($value, " \n\r\t"));
        if ($code === '') {
            return null;
        }
        if (!preg_match('/\A[A-Z0-9_-]{1,64}\z/', $code)) {
            throw new RequestException('invalid_request', 'Промокод должен содержать до 64 латинских букв, цифр, дефисов или подчёркиваний.');
        }

        return $code;
    }
}
