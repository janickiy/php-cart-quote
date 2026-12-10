<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\helpers\Json;

/** @var string $specUrl */
/** @var string $cssUrl */
/** @var string $scriptUrl */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API расчёта корзины</title>
    <link rel="stylesheet" href="<?= Html::encode($cssUrl) ?>">
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="<?= Html::encode($scriptUrl) ?>"></script>
    <script>
        SwaggerUIBundle({
            dom_id: '#swagger-ui',
            url: <?= Json::htmlEncode($specUrl) ?>,
            deepLinking: true,
            validatorUrl: null
        });
    </script>
</body>
</html>
