<?php

declare(strict_types=1);

namespace Shop\Infrastructure;

use RuntimeException;
use Shop\Domain\Catalog;
use Shop\Domain\CatalogMapper;
use Shop\Domain\CatalogRepository;
use Shop\Infrastructure\Record\CategoryPromotionRecord;
use Shop\Infrastructure\Record\CategoryRecord;
use Shop\Infrastructure\Record\PolicyRecord;
use Shop\Infrastructure\Record\ProductCategoryRecord;
use Shop\Infrastructure\Record\ProductRecord;
use Shop\Infrastructure\Record\PromoCodeRecord;
use Shop\Infrastructure\Record\SellerRecord;
use yii\db\Connection;
use yii\db\Transaction;

final readonly class PostgresCatalogRepository implements CatalogRepository
{
    /**
     * Настраивает загрузку каталога из PostgreSQL и преобразование записей в доменные сущности.
     *
     * @param Connection $db Подключение Yii к базе данных каталога.
     * @param CatalogMapper $mapper Преобразователь записей из базы данных в объект каталога.
     */
    public function __construct(private Connection $db, private CatalogMapper $mapper)
    {
    }

    /**
     * Читает связанные таблицы в одной транзакции REPEATABLE READ, чтобы все запросы
     * видели одну версию каталога, и передаёт записи в DataMapper.
     *
     * @return Catalog Снимок каталога с продавцами в порядке, заданном для платежей.
     * @throws RuntimeException Если в базе отсутствует запись с условиями доставки и выдачи подарка.
     * @throws \yii\db\Exception Если не удалось выполнить транзакцию или запрос к базе данных.
     */
    public function load(): Catalog
    {
        return $this->db->transaction(function (Connection $db): Catalog {
            $policy = PolicyRecord::find()->where(['id' => 1])->asArray()->one($db);
            if ($policy === null) {
                throw new RuntimeException('Catalog policy is missing. Run the catalog migrations.');
            }

            return $this->mapper->map([
                'sellers' => SellerRecord::find()->orderBy('position')->asArray()->all($db),
                'categories' => CategoryRecord::find()->orderBy('id')->asArray()->all($db),
                'products' => ProductRecord::find()->orderBy('id')->asArray()->all($db),
                'productCategories' => ProductCategoryRecord::find()->orderBy(['product_id' => SORT_ASC, 'category_id' => SORT_ASC])->asArray()->all($db),
                'categoryPromotions' => CategoryPromotionRecord::find()->orderBy('id')->asArray()->all($db),
                'promoCodes' => PromoCodeRecord::find()->orderBy('code')->asArray()->all($db),
                'policy' => $policy,
            ]);
        }, Transaction::REPEATABLE_READ);
    }
}
