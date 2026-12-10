<?php

declare(strict_types=1);

namespace Shop\Application;

use DateTimeImmutable;
use DateTimeZone;
use Shop\Domain\Catalog;
use Shop\Domain\CatalogRepository;

final class CartQuoteService
{
    private const REGISTERED_DISCOUNT = 5;

    /**
     * Подключает к сервису источник данных для расчёта корзины.
     *
     * @param CatalogRepository $repository Репозиторий товаров, акций и условий заказа.
     */
    public function __construct(private readonly CatalogRepository $repository)
    {
    }

    /**
     * Рассчитывает стоимость товаров с учётом скидок, определяет подарок и стоимость
     * доставки, затем распределяет сумму заказа между продавцами.
     *
     * @param QuoteRequest $request Товары с количеством, признак регистрации, способ доставки и промокод.
     * @param DateTimeImmutable $now Момент расчёта. Сроки акций проверяются по московской дате.
     * @return array<string, mixed> Строки корзины, статус промокода, подарок, доставка, итог и платежи в рублях.
     * @throws RequestException Если хотя бы один товар из запроса отсутствует в каталоге.
     */
    public function quote(QuoteRequest $request, DateTimeImmutable $now): array
    {
        $catalog = $this->repository->load();
        $date = $now->setTimezone(new DateTimeZone('Europe/Moscow'))->format('Y-m-d');
        $registeredPercent = $request->registered ? self::REGISTERED_DISCOUNT : 0;
        $items = [];
        $subtotalBeforePromo = 0;

        foreach ($request->items as $productId => $quantity) {
            $product = $catalog->products[$productId] ?? null;
            if ($product === null) {
                throw new RequestException('unknown_product', "Товар с идентификатором $productId не найден.");
            }

            $categoryPercent = $catalog->categoryDiscountOn($product->categoryIds, $date);
            $subtotalBeforePromo += self::discountedPrice($product->price, $registeredPercent, $categoryPercent) * $quantity;
            $items[] = [
                'productId' => $productId,
                'name' => $product->name,
                'sellerId' => $product->sellerId,
                'quantity' => $quantity,
                'baseUnitPrice' => $product->price,
                'unitPrice' => 0,
                'lineTotal' => 0,
                'discounts' => [
                    'registeredPercent' => $registeredPercent,
                    'categoryPercent' => $categoryPercent,
                    'promoPercent' => 0,
                ],
            ];
        }

        $promo = $this->promo($catalog, $request->promoCode, $date, $subtotalBeforePromo);
        $sellerAmounts = array_fill_keys(array_keys($catalog->sellers), 0);
        $subtotal = 0;

        foreach ($items as $index => $item) {
            $price = self::discountedPrice(
                $item['baseUnitPrice'],
                $registeredPercent,
                $item['discounts']['categoryPercent'],
                $promo['percent'],
            );
            $lineTotal = $price * $item['quantity'];
            $items[$index]['unitPrice'] = $price;
            $items[$index]['lineTotal'] = $lineTotal;
            $items[$index]['discounts']['promoPercent'] = $promo['percent'];
            $subtotal += $lineTotal;
            $sellerAmounts[$item['sellerId']] += $lineTotal;
        }

        $qualifiesForReward = $subtotal >= $catalog->rewardThreshold;
        $deliverySellerId = $catalog->deliverySellerId;
        $deliveryPrice = $qualifiesForReward && $request->delivery === 'standard'
            ? 0
            : $catalog->delivery[$request->delivery];
        $sellerAmounts[$deliverySellerId] += $deliveryPrice;

        $payments = [];
        foreach ($catalog->sellers as $sellerId => $seller) {
            $payments[] = [
                'sellerId' => $sellerId,
                'name' => $seller->name,
                'amount' => $sellerAmounts[$sellerId],
            ];
        }

        return [
            'currency' => 'RUB',
            'date' => $date,
            'items' => $items,
            'promoCode' => $promo,
            'subtotalBeforePromo' => $subtotalBeforePromo,
            'subtotal' => $subtotal,
            'gift' => $qualifiesForReward ? $this->gift($catalog) : null,
            'delivery' => [
                'method' => $request->delivery,
                'price' => $deliveryPrice,
                'sellerId' => $deliverySellerId,
            ],
            'total' => $subtotal + $deliveryPrice,
            'payments' => $payments,
        ];
    }

    /**
     * Проверяет срок действия промокода и минимальную сумму заказа для его применения.
     *
     * @param Catalog $catalog Снимок каталога с условиями промокодов.
     * @param string|null $code Нормализованный промокод или null, если покупатель его не указал.
     * @param string $date Дата расчёта по Москве в формате Y-m-d.
     * @param int $subtotalBeforePromo Сумма товаров в рублях после скидок за регистрацию и по категории.
     * @return array{code: string|null, status: string, percent: int} Код, статус проверки и применённый процент скидки.
     */
    private function promo(Catalog $catalog, ?string $code, string $date, int $subtotalBeforePromo): array
    {
        $promo = $code === null ? null : ($catalog->promoCodes[$code] ?? null);
        $status = match (true) {
            $code === null => 'not_provided',
            $promo === null => 'unknown',
            !$promo->promotion->isActiveOn($date) => 'inactive',
            $subtotalBeforePromo < ($promo->minSubtotal ?? 0) => 'minimum_not_met',
            default => 'applied',
        };

        return [
            'code' => $code,
            'status' => $status,
            'percent' => $status === 'applied' ? $promo->promotion->percent : 0,
        ];
    }

    /**
     * Формирует отдельную бесплатную строку для подарка при достижении порога заказа.
     *
     * @param Catalog $catalog Снимок каталога с идентификатором подарка и данными товара.
     * @return array<string, int|string> Данные товара и продавца, количество 1, нулевая цена и сумма строки.
     */
    private function gift(Catalog $catalog): array
    {
        $product = $catalog->products[$catalog->giftProductId];

        return [
            'productId' => $product->id,
            'name' => $product->name,
            'sellerId' => $product->sellerId,
            'quantity' => 1,
            'unitPrice' => 0,
            'lineTotal' => 0,
        ];
    }

    /**
     * Последовательно применяет скидки и один раз округляет цену за штуку до целого рубля.
     * При ровно половине рубля округляет вверх.
     *
     * @param int $price Исходная цена одной единицы товара в рублях.
     * @param int $registeredPercent Процент скидки за регистрацию покупателя.
     * @param int $categoryPercent Наибольшая действующая скидка по категориям товара в процентах.
     * @param int $promoPercent Процент скидки по промокоду. До проверки промокода используется 0.
     * @return int Цена одной единицы товара после скидок в рублях.
     */
    private static function discountedPrice(
        int $price,
        int $registeredPercent,
        int $categoryPercent,
        int $promoPercent = 0,
    ): int {
        $scaledPrice = $price * (100 - $registeredPercent) * (100 - $categoryPercent) * (100 - $promoPercent);

        // Знаменатель трёх процентных множителей равен 100³. Для округления прибавляем его половину.
        return intdiv($scaledPrice + 500_000, 1_000_000);
    }
}
