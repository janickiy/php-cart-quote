<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class Catalog
{
    /**
     * Объединяет данные каталога и условия заказа в единый снимок для расчёта корзины.
     *
     * @param array<string, Product> $products Товары по идентификаторам.
     * @param array<string, Category> $categories Категории по идентификаторам, включая родительские категории.
     * @param array<array-key, PromoCode> $promoCodes Условия применения промокодов по значению кода.
     * @param array<string, Seller> $sellers Продавцы по идентификаторам в порядке вывода платежей.
     * @param array{standard: int, express: int} $delivery Тарифы обычной и экспресс-доставки в рублях.
     * @param string $deliverySellerId Идентификатор продавца, в платёж которого входит доставка.
     * @param int $rewardThreshold Минимальная сумма товаров после скидок в рублях для подарка и бесплатной обычной доставки.
     * @param string $giftProductId Идентификатор товара, который покупатель получает в подарок.
     */
    public function __construct(
        public array $products,
        public array $categories,
        public array $promoCodes,
        public array $sellers,
        public array $delivery,
        public string $deliverySellerId,
        public int $rewardThreshold,
        public string $giftProductId,
    ) {
    }

    /**
     * Создаёт доменные сущности каталога из массива, сохраняя связи по идентификаторам.
     *
     * @param array<string, mixed> $data Данные товаров, категорий, промокодов, продавцов, доставки и подарка.
     * @return self Снимок каталога с условиями заказа.
     */
    public static function fromArray(array $data): self
    {
        $products = [];
        foreach ($data['products'] as $id => $product) {
            $products[$id] = new Product($id, $product['name'], $product['price'], $product['sellerId'], $product['categories']);
        }

        $categories = [];
        foreach ($data['categories'] as $id => $category) {
            $categories[$id] = new Category(
                $id,
                $category['parentId'],
                $category['hidden'],
                array_map(Promotion::fromArray(...), $category['promotions']),
            );
        }

        $promoCodes = [];
        foreach ($data['promoCodes'] as $code => $promo) {
            $promoCodes[$code] = new PromoCode((string) $code, Promotion::fromArray($promo), $promo['minSubtotal'] ?? null);
        }

        $sellers = [];
        foreach ($data['sellers'] as $id => $seller) {
            $sellers[$id] = new Seller($id, $seller['name']);
        }

        return new self(
            $products,
            $categories,
            $promoCodes,
            $sellers,
            $data['delivery'],
            $data['deliverySellerId'],
            $data['reward']['threshold'],
            $data['reward']['giftProductId'],
        );
    }

    /**
     * Выбирает наибольшую действующую скидку среди категорий товара и всех их предков.
     * Скрытая категория не прерывает поиск акций у её предков.
     *
     * @param list<string> $categoryIds Идентификаторы категорий, к которым непосредственно отнесён товар.
     * @param string $date Дата расчёта по Москве в формате Y-m-d.
     * @return int Процент скидки или 0, если подходящих акций нет.
     */
    public function categoryDiscountOn(array $categoryIds, string $date): int
    {
        $visited = [];
        $percent = 0;

        foreach ($categoryIds as $categoryId) {
            while ($categoryId !== null && !isset($visited[$categoryId])) {
                $visited[$categoryId] = true;
                $category = $this->categories[$categoryId];
                $percent = max($percent, $category->discountOn($date));
                $categoryId = $category->parentId;
            }
        }

        return $percent;
    }

    /**
     * Преобразует сущности и условия заказа в массив для просмотра каталога администратором.
     *
     * @return array<string, mixed> Снимок каталога в формате, который принимает fromArray().
     */
    public function toArray(): array
    {
        return [
            'products' => array_map(static fn (Product $product): array => [
                'name' => $product->name,
                'price' => $product->price,
                'sellerId' => $product->sellerId,
                'categories' => $product->categoryIds,
            ], $this->products),
            'categories' => array_map(static fn (Category $category): array => [
                'parentId' => $category->parentId,
                'hidden' => $category->hidden,
                'promotions' => array_map(static fn (Promotion $promotion): array => $promotion->toArray(), $category->promotions),
            ], $this->categories),
            'promoCodes' => array_map(static function (PromoCode $promo): array {
                $data = $promo->promotion->toArray();
                if ($promo->minSubtotal !== null) {
                    $data['minSubtotal'] = $promo->minSubtotal;
                }

                return $data;
            }, $this->promoCodes),
            'sellers' => array_map(static fn (Seller $seller): array => ['name' => $seller->name], $this->sellers),
            'delivery' => $this->delivery,
            'deliverySellerId' => $this->deliverySellerId,
            'reward' => [
                'threshold' => $this->rewardThreshold,
                'giftProductId' => $this->giftProductId,
            ],
        ];
    }
}
