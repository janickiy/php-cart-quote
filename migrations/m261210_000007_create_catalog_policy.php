<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000007_create_catalog_policy extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_policy}}', [
            'id' => $this->smallInteger()->notNull(),
            'standard_price' => $this->integer()->notNull(),
            'express_price' => $this->integer()->notNull(),
            'delivery_seller_id' => $this->string(64)->notNull(),
            'gift_threshold' => $this->integer()->notNull(),
            'gift_product_id' => $this->string(64)->notNull(),
            'PRIMARY KEY (id)',
        ]);
        $this->addForeignKey('fk_catalog_policy_seller', '{{%catalog_policy}}', 'delivery_seller_id', '{{%catalog_seller}}', 'id');
        $this->addForeignKey('fk_catalog_policy_gift', '{{%catalog_policy}}', 'gift_product_id', '{{%catalog_product}}', 'id');
        $this->addCheck('ck_catalog_policy_id', '{{%catalog_policy}}', 'id = 1');
        $this->addCheck('ck_catalog_policy_prices', '{{%catalog_policy}}', 'standard_price >= 0 AND express_price > 0');
        $this->addCheck('ck_catalog_policy_threshold', '{{%catalog_policy}}', 'gift_threshold >= 0');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_policy}}');
    }
}
