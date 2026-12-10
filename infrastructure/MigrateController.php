<?php

declare(strict_types=1);

namespace Shop\Infrastructure;

use yii\db\Connection;

final class MigrateController extends \yii\console\controllers\MigrateController
{
    private const OLD_SCHEMA = 'm261210_000001_create_catalog';
    private const TABLE_MIGRATIONS = [
        'm261210_000001_create_catalog_seller',
        'm261210_000002_create_catalog_category',
        'm261210_000003_create_catalog_product',
        'm261210_000004_create_catalog_product_category',
        'm261210_000005_create_catalog_category_promotion',
        'm261210_000006_create_catalog_promo_code',
        'm261210_000007_create_catalog_policy',
    ];

    /**
     * Согласует историю старой базы с новыми именами до выбора миграций для запуска или отката.
     *
     * @param \yii\base\Action $action Команда управления миграциями.
     * @return bool Разрешено ли выполнение команды.
     */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (in_array($action->id, ['up', 'down', 'redo', 'to'], true)) {
            $history = $this->getMigrationHistory(null);
            if (isset($history[self::OLD_SCHEMA])) {
                $this->splitCatalogHistory((int) $history[self::OLD_SCHEMA]);
            }
        }

        return true;
    }

    /**
     * Заменяет запись о создании каталога семью записями и обновляет имя миграции демоданных.
     *
     * @param int $appliedAt Исходное время создания схемы, определяющее порядок отката в Yii.
     */
    private function splitCatalogHistory(int $appliedAt): void
    {
        $this->db->transaction(function (Connection $db) use ($appliedAt): void {
            $deleted = $db->createCommand()->delete($this->migrationTable, ['version' => self::OLD_SCHEMA])->execute();
            if ($deleted === 0) {
                return;
            }

            $rows = [];
            foreach (self::TABLE_MIGRATIONS as $version) {
                $rows[] = [$version, $appliedAt];
            }
            $db->createCommand()->batchInsert($this->migrationTable, ['version', 'apply_time'], $rows)->execute();
            $db->createCommand()->update(
                $this->migrationTable,
                ['version' => 'm261210_000008_seed_catalog'],
                ['version' => 'm261210_000002_seed_catalog'],
            )->execute();
        });
    }
}
