<?php

declare(strict_types=1);

namespace Shop\Modules\Api\Controllers;

use Yii;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class SwaggerController extends Controller
{
    private const ASSET_TYPES = [
        'swagger-ui.css' => 'text/css; charset=UTF-8',
        'swagger-ui-bundle.js' => 'application/javascript; charset=UTF-8',
    ];

    /**
     * Разрешает загрузку страницы Swagger UI, спецификации и её ресурсов только по GET.
     *
     * @return array<string, mixed> Настройки фильтра HTTP-методов для действий контроллера.
     */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'openapi' => ['GET'],
                    'asset' => ['GET'],
                ],
            ],
        ];
    }

    /**
     * Формирует страницу Swagger UI со ссылками на спецификацию, стили и скрипт.
     *
     * @return string HTML-код интерактивной документации API.
     */
    public function actionIndex(): string
    {
        Yii::$app->response->format = Response::FORMAT_HTML;

        return $this->renderPartial('index', [
            'specUrl' => Url::to(['/api/swagger/openapi']),
            'cssUrl' => Url::to(['/api/swagger/asset', 'file' => 'swagger-ui.css']),
            'scriptUrl' => Url::to(['/api/swagger/asset', 'file' => 'swagger-ui-bundle.js']),
        ]);
    }

    /**
     * Загружает спецификацию OpenAPI и подставляет базовый путь приложения в список серверов.
     *
     * @return Response Ответ со спецификацией в формате JSON.
     * @throws \JsonException Если файл спецификации содержит некорректный JSON.
     */
    public function actionOpenapi(): Response
    {
        $spec = json_decode(file_get_contents(__DIR__ . '/../openapi.json'), true, flags: JSON_THROW_ON_ERROR);
        $spec['servers'] = [['url' => Yii::$app->request->getBaseUrl() ?: '/']];

        return $this->asJson($spec);
    }

    /**
     * Отдаёт локальный файл стилей или скрипт Swagger UI с соответствующим MIME-типом.
     *
     * @param string $file Имя файла из URL, допустимы swagger-ui.css и swagger-ui-bundle.js.
     * @return Response Ответ с содержимым файла для загрузки браузером.
     * @throws NotFoundHttpException Если имя файла отсутствует в списке разрешённых ресурсов.
     */
    public function actionAsset(string $file): Response
    {
        $mimeType = self::ASSET_TYPES[$file] ?? throw new NotFoundHttpException();

        return Yii::$app->response->sendFile(Yii::getAlias('@vendor/swagger-api/swagger-ui/' . $file), $file, [
            'mimeType' => $mimeType,
            'inline' => true,
        ]);
    }
}
