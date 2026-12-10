<?php

declare(strict_types=1);

namespace Shop\Domain;

final readonly class Promotion
{
    /**
     * Задаёт размер скидки и период её действия для категории или промокода.
     *
     * @param int $percent Размер скидки в процентах.
     * @param string $startsOn Первый день действия скидки по Москве в формате Y-m-d.
     * @param string $endsOn Последний день действия скидки по Москве в формате Y-m-d.
     */
    public function __construct(
        public int $percent,
        public string $startsOn,
        public string $endsOn,
    ) {
    }

    /**
     * Создаёт акцию из данных каталога.
     *
     * @param array{percent: int, startsOn: string, endsOn: string} $data Процент скидки и даты начала и окончания акции.
     * @return self Акция с заданным размером скидки и сроком действия.
     */
    public static function fromArray(array $data): self
    {
        return new self($data['percent'], $data['startsOn'], $data['endsOn']);
    }

    /**
     * Проверяет, входит ли дата в период действия акции, включая первый и последний дни.
     *
     * @param string $date Дата расчёта по Москве в формате Y-m-d.
     * @return bool Признак действия акции на указанную дату.
     */
    public function isActiveOn(string $date): bool
    {
        return $this->startsOn <= $date && $date <= $this->endsOn;
    }

    /**
     * Преобразует акцию в массив для включения в снимок каталога.
     *
     * @return array{percent: int, startsOn: string, endsOn: string} Процент скидки и границы периода её действия.
     */
    public function toArray(): array
    {
        return [
            'percent' => $this->percent,
            'startsOn' => $this->startsOn,
            'endsOn' => $this->endsOn,
        ];
    }
}
