<?php

declare(strict_types=1);

use Shop\Application\CartQuoteService;
use Shop\Domain\CatalogMapper;
use Shop\Domain\CatalogRepository;
use Shop\Infrastructure\ActiveRecordCatalogMapper;
use Shop\Infrastructure\PostgresCatalogRepository;
use Shop\Modules\Admin\Module as AdminModule;
use Shop\Modules\Api\Module as ApiModule;
use Shop\Modules\Api\ErrorResponse;
use yii\db\Connection;
use yii\di\Instance;
use yii\log\FileTarget;
use yii\web\Response;

return [
    'id' => 'cart-api',
    'basePath' => dirname(__DIR__),
    'language' => 'ru',
    'timeZone' => 'Europe/Moscow',
    'bootstrap' => ['log'],
    'modules' => [
        'api' => ApiModule::class,
        'admin' => AdminModule::class,
    ],
    'container' => [
        'definitions' => [
            'db' => static fn (): Connection => Yii::$app->get('db'),
            CatalogRepository::class => [PostgresCatalogRepository::class, [Instance::of('db')]],
            CatalogMapper::class => ActiveRecordCatalogMapper::class,
            CartQuoteService::class => CartQuoteService::class,
        ],
    ],
    'components' => [
        'db' => require __DIR__ . '/db.php',
        'request' => [
            'enableCookieValidation' => false,
        ] + (PHP_SAPI === 'cli-server' ? ['scriptUrl' => '/index.php'] : []),
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'cache' => null,
            'rules' => [
                'cart/quote' => 'api/cart/quote',
                'swagger' => 'api/swagger/index',
                'swagger/openapi.json' => 'api/swagger/openapi',
                'swagger/assets/<file:[a-z0-9.-]+>' => 'api/swagger/asset',
                'admin/catalog' => 'admin/catalog/index',
            ],
        ],
        'response' => [
            'format' => Response::FORMAT_JSON,
            'on beforeSend' => [ErrorResponse::class, 'beforeSend'],
        ],
        'log' => [
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'levels' => ['error', 'warning'],
                    'logVars' => [],
                ],
            ],
        ],
    ],
];
