<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class Category
{
    /**
     * Создаёт категорию с указанием её места в иерархии и собственных акций.
     *
     * @param string $id Идентификатор категории в каталоге.
     * @param string|null $parentId Идентификатор родительской категории или null для корневой категории.
     * @param bool $hidden Признак скрытой категории, собственные акции которой отключены.
     * @param list<Promotion> $promotions Акции, назначенные непосредственно этой категории.
     */
    public function __construct(
        public string $id,
        public ?string $parentId,
        public bool $hidden,
        public array $promotions,
    ) {
    }

    /**
     * Выбирает наибольшую скидку среди собственных акций категории на указанную дату.
     *
     * @param string $date Дата расчёта по Москве в формате Y-m-d.
     * @return int Процент скидки или 0, если категория скрыта либо действующих акций нет.
     */
    public function discountOn(string $date): int
    {
        if ($this->hidden) {
            return 0;
        }

        $percent = 0;
        foreach ($this->promotions as $promotion) {
            if ($promotion->isActiveOn($date)) {
                $percent = max($percent, $promotion->percent);
            }
        }

        return $percent;
    }
}
