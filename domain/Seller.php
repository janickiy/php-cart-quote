<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class Seller
{
    /**
     * Создаёт запись о юридическом лице, которому перечисляется часть оплаты заказа.
     *
     * @param string $id Идентификатор продавца для распределения стоимости товаров и доставки.
     * @param string $name Наименование юридического лица в списке платежей.
     */
    public function __construct(public string $id, public string $name)
    {
    }
}
