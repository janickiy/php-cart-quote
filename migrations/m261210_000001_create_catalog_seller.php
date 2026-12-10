<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000001_create_catalog_seller extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_seller}}', [
            'id' => $this->string(64)->notNull(),
            'name' => $this->string()->notNull(),
            'position' => $this->smallInteger()->notNull()->unique(),
            'PRIMARY KEY (id)',
        ]);
        $this->addCheck('ck_catalog_seller_position', '{{%catalog_seller}}', 'position IN (1, 2)');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_seller}}');
    }
}
