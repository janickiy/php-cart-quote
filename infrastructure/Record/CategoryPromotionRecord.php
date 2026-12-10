<?php

declare(strict_types=1);

namespace Shop\Infrastructure\Record;

use yii\db\ActiveRecord;

final class CategoryPromotionRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%catalog_category_promotion}}';
    }
}
