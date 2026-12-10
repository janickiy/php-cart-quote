<?php

declare(strict_types=1);

namespace Shop\Domain;

interface CatalogRepository
{
    /**
     * Загружает согласованный снимок каталога для расчёта корзины или просмотра администратором.
     *
     * @return Catalog Товары, продавцы, категории, акции, промокоды и условия заказа.
     */
    public function load(): Catalog;
}
