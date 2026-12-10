<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000008_seed_catalog extends Migration
{
    public function safeUp(): void
    {
        $catalog = $this->catalog();
        $sellers = [];
        $position = 1;
        foreach ($catalog['sellers'] as $id => $seller) {
            $sellers[] = [$id, $seller['name'], $position++];
        }
        $this->batchInsert('{{%catalog_seller}}', ['id', 'name', 'position'], $sellers);

        $categories = [];
        $categoryPromotions = [];
        foreach ($catalog['categories'] as $id => $category) {
            $categories[] = [$id, $category['parentId'], $category['hidden']];
            foreach ($category['promotions'] as $promotion) {
                $categoryPromotions[] = [$id, $promotion['percent'], $promotion['startsOn'], $promotion['endsOn']];
            }
        }
        $this->batchInsert('{{%catalog_category}}', ['id', 'parent_id', 'hidden'], $categories);
        $this->batchInsert(
            '{{%catalog_category_promotion}}',
            ['category_id', 'percent', 'starts_on', 'ends_on'],
            $categoryPromotions,
        );

        $products = [];
        $productCategories = [];
        foreach ($catalog['products'] as $id => $product) {
            $products[] = [$id, $product['name'], $product['price'], $product['sellerId']];
            foreach ($product['categories'] as $categoryId) {
                $productCategories[] = [$id, $categoryId];
            }
        }
        $this->batchInsert('{{%catalog_product}}', ['id', 'name', 'price', 'seller_id'], $products);
        $this->batchInsert('{{%catalog_product_category}}', ['product_id', 'category_id'], $productCategories);

        $promoCodes = [];
        foreach ($catalog['promoCodes'] as $code => $promo) {
            $promoCodes[] = [$code, $promo['percent'], $promo['startsOn'], $promo['endsOn'], $promo['minSubtotal'] ?? null];
        }
        $this->batchInsert(
            '{{%catalog_promo_code}}',
            ['code', 'percent', 'starts_on', 'ends_on', 'min_subtotal'],
            $promoCodes,
        );
        $this->insert('{{%catalog_policy}}', [
            'id' => 1,
            'standard_price' => $catalog['delivery']['standard'],
            'express_price' => $catalog['delivery']['express'],
            'delivery_seller_id' => $catalog['deliverySellerId'],
            'gift_threshold' => $catalog['reward']['threshold'],
            'gift_product_id' => $catalog['reward']['giftProductId'],
        ]);
    }

    public function safeDown(): void
    {
        $catalog = $this->catalog();
        $categories = ['id' => array_keys($catalog['categories'])];

        $this->delete('{{%catalog_policy}}', ['id' => 1]);
        $this->delete('{{%catalog_promo_code}}', ['code' => array_keys($catalog['promoCodes'])]);
        $this->delete('{{%catalog_product}}', ['id' => array_keys($catalog['products'])]);
        $this->delete('{{%catalog_category}}', $categories);
        $this->delete('{{%catalog_seller}}', ['id' => array_keys($catalog['sellers'])]);
    }

    private function catalog(): array
    {
        $data = file_get_contents(__DIR__ . '/../data/catalog.json');
        if ($data === false) {
            throw new RuntimeException('Could not read the initial catalog.');
        }

        return json_decode($data, true, 32, JSON_THROW_ON_ERROR);
    }
}
