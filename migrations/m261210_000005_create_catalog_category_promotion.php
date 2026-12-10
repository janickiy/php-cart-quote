<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000005_create_catalog_category_promotion extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_category_promotion}}', [
            'id' => $this->primaryKey(),
            'category_id' => $this->string(64)->notNull(),
            'percent' => $this->smallInteger()->notNull(),
            'starts_on' => $this->date()->notNull(),
            'ends_on' => $this->date()->notNull(),
        ]);
        $this->addForeignKey('fk_catalog_promotion_category', '{{%catalog_category_promotion}}', 'category_id', '{{%catalog_category}}', 'id', 'CASCADE');
        $this->addCheck('ck_catalog_promotion_percent', '{{%catalog_category_promotion}}', 'percent BETWEEN 1 AND 100');
        $this->addCheck('ck_catalog_promotion_dates', '{{%catalog_category_promotion}}', 'starts_on <= ends_on');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_category_promotion}}');
    }
}
