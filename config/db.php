<?php

declare(strict_types=1);

use yii\db\Connection;

return [
    'class' => Connection::class,
    'dsn' => getenv('DB_DSN') ?: sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_PORT') ?: '5432',
        getenv('DB_NAME') ?: 'cart',
    ),
    'username' => getenv('DB_USER') ?: 'cart',
    'password' => getenv('DB_PASSWORD') ?: 'cart',
    'charset' => 'utf8',
];
