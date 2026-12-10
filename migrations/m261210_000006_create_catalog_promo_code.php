<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261210_000006_create_catalog_promo_code extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%catalog_promo_code}}', [
            'code' => $this->string(64)->notNull(),
            'percent' => $this->smallInteger()->notNull(),
            'starts_on' => $this->date()->notNull(),
            'ends_on' => $this->date()->notNull(),
            'min_subtotal' => $this->integer(),
            'PRIMARY KEY (code)',
        ]);
        $this->addCheck('ck_catalog_promo_code_format', '{{%catalog_promo_code}}', "code ~ '^[A-Z0-9_-]{1,64}$'");
        $this->addCheck('ck_catalog_promo_code_percent', '{{%catalog_promo_code}}', 'percent BETWEEN 1 AND 100');
        $this->addCheck('ck_catalog_promo_code_dates', '{{%catalog_promo_code}}', 'starts_on <= ends_on');
        $this->addCheck('ck_catalog_promo_code_minimum', '{{%catalog_promo_code}}', 'min_subtotal >= 0');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%catalog_promo_code}}');
    }
}
