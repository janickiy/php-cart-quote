<?php

declare(strict_types=1);

namespace Shop\Domain;

interface CatalogMapper
{
    /**
     * Преобразует данные хранилища в доменные сущности каталога.
     *
     * @param array<string, array> $records Записи одного снимка, сгруппированные по типу данных.
     * @return Catalog Каталог с восстановленными связями между товарами, категориями и продавцами.
     */
    public function map(array $records): Catalog;
}
