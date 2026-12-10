<?php

declare(strict_types=1);

namespace Shop\Infrastructure\Record;

use yii\db\ActiveRecord;

final class PolicyRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%catalog_policy}}';
    }
}
