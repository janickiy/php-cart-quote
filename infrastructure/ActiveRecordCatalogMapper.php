<?php

declare(strict_types=1);

namespace Shop\Infrastructure;

use Shop\Domain\Catalog;
use Shop\Domain\CatalogMapper;

final class ActiveRecordCatalogMapper implements CatalogMapper
{
    /**
     * Группирует акции по категориям, связывает категории с товарами и приводит значения
     * из PostgreSQL к типам, которые используют доменные сущности.
     *
     * @param array<string, array> $records Результаты запросов ActiveRecord к таблицам каталога.
     *     Ключ policy содержит одну запись с условиями заказа, остальные ключи содержат списки строк.
     * @return Catalog Каталог с товарами, продавцами, скидками, тарифами доставки и условиями подарка.
     */
    public function map(array $records): Catalog
    {
        $sellers = [];
        foreach ($records['sellers'] as $row) {
            $sellers[$row['id']] = ['name' => $row['name']];
        }

        $promotionsByCategory = [];
        foreach ($records['categoryPromotions'] as $row) {
            $promotionsByCategory[$row['category_id']][] = $this->promotion($row);
        }

        $categories = [];
        foreach ($records['categories'] as $row) {
            $id = $row['id'];
            $categories[$id] = [
                'parentId' => $row['parent_id'],
                'hidden' => in_array($row['hidden'], [true, 1, '1', 't', 'true'], true),
                'promotions' => $promotionsByCategory[$id] ?? [],
            ];
        }

        $categoriesByProduct = [];
        foreach ($records['productCategories'] as $row) {
            $categoriesByProduct[$row['product_id']][] = $row['category_id'];
        }

        $products = [];
        foreach ($records['products'] as $row) {
            $id = $row['id'];
            $products[$id] = [
                'name' => $row['name'],
                'price' => (int) $row['price'],
                'sellerId' => $row['seller_id'],
                'categories' => $categoriesByProduct[$id] ?? [],
            ];
        }

        $promoCodes = [];
        foreach ($records['promoCodes'] as $row) {
            $code = $row['code'];
            $promoCodes[$code] = $this->promotion($row);
            if ($row['min_subtotal'] !== null) {
                $promoCodes[$code]['minSubtotal'] = (int) $row['min_subtotal'];
            }
        }

        $policy = $records['policy'];
        return Catalog::fromArray([
            'products' => $products,
            'categories' => $categories,
            'promoCodes' => $promoCodes,
            'sellers' => $sellers,
            'delivery' => [
                'standard' => (int) $policy['standard_price'],
                'express' => (int) $policy['express_price'],
            ],
            'deliverySellerId' => $policy['delivery_seller_id'],
            'reward' => [
                'threshold' => (int) $policy['gift_threshold'],
                'giftProductId' => $policy['gift_product_id'],
            ],
        ]);
    }

    /**
     * Преобразует общие поля акции категории или промокода в формат доменной модели.
     *
     * @param array<string, mixed> $row Строка с процентом скидки (percent) и датами начала и окончания (starts_on, ends_on).
     * @return array{percent: int, startsOn: string, endsOn: string} Размер скидки и обе границы срока действия.
     */
    private function promotion(array $row): array
    {
        return [
            'percent' => (int) $row['percent'],
            'startsOn' => $row['starts_on'],
            'endsOn' => $row['ends_on'],
        ];
    }
}
