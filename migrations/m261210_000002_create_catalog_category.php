<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000002_create_catalog_category extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_category}}', [
            'id' => $this->string(64)->notNull(),
            'parent_id' => $this->string(64),
            'hidden' => $this->boolean()->notNull()->defaultValue(false),
            'PRIMARY KEY (id)',
        ]);
        $this->addForeignKey('fk_catalog_category_parent', '{{%catalog_category}}', 'parent_id', '{{%catalog_category}}', 'id');
        $this->addCheck('ck_catalog_category_parent', '{{%catalog_category}}', 'parent_id <> id');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_category}}');
    }
}
