<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class PromoCode
{
    /**
     * Связывает промокод с акцией и условием по минимальной сумме заказа.
     *
     * @param string $code Значение промокода для поиска в каталоге.
     * @param Promotion $promotion Размер скидки и срок действия промокода.
     * @param int|null $minSubtotal Минимальная сумма товаров в рублях после скидок за регистрацию и по категории.
     *     Значение null означает, что промокод действует при любой сумме заказа.
     */
    public function __construct(
        public string $code,
        public Promotion $promotion,
        public ?int $minSubtotal,
    ) {
    }
}
