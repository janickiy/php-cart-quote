<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class Product
{
    /**
     * Создаёт товар с базовой ценой и привязкой к продавцу и категориям.
     *
     * @param string $id Идентификатор товара, используемый в строках корзины.
     * @param string $name Название товара для отображения в расчёте.
     * @param int $price Цена одной единицы товара в рублях до применения скидок.
     * @param string $sellerId Идентификатор продавца, которому причитается оплата за товар.
     * @param list<string> $categoryIds Идентификаторы категорий товара для поиска действующих акций.
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $price,
        public string $sellerId,
        public array $categoryIds,
    ) {
    }
}
