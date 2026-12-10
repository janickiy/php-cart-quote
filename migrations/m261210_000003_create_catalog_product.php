<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000003_create_catalog_product extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_product}}', [
            'id' => $this->string(64)->notNull(),
            'name' => $this->string()->notNull(),
            'price' => $this->integer()->notNull(),
            'seller_id' => $this->string(64)->notNull(),
            'PRIMARY KEY (id)',
        ]);
        $this->addForeignKey('fk_catalog_product_seller', '{{%catalog_product}}', 'seller_id', '{{%catalog_seller}}', 'id');
        $this->addCheck('ck_catalog_product_price', '{{%catalog_product}}', 'price >= 0');
        $this->addCheck('ck_catalog_product_id', '{{%catalog_product}}', "id ~ '^[a-z][a-z0-9_-]{0,63}$'");
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_product}}');
    }
}
