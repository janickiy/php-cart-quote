<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000004_create_catalog_product_category extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_product_category}}', [
            'product_id' => $this->string(64)->notNull(),
            'category_id' => $this->string(64)->notNull(),
            'PRIMARY KEY (product_id, category_id)',
        ]);
        $this->addForeignKey('fk_catalog_link_product', '{{%catalog_product_category}}', 'product_id', '{{%catalog_product}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_catalog_link_category', '{{%catalog_product_category}}', 'category_id', '{{%catalog_category}}', 'id', 'CASCADE');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_product_category}}');
    }
}
