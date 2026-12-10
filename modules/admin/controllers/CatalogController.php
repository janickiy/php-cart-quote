<?php

declare(strict_types=1);

namespace Shop\Modules\Admin\Controllers;

use Shop\Domain\CatalogRepository;
use Shop\Modules\Api\HttpError;
use Shop\Modules\Api\JsonController;
use Yii;
use yii\web\NotFoundHttpException;

final class CatalogController extends JsonController
{
    /**
     * Инициализирует контроллер администратора и подключает репозиторий каталога.
     *
     * @param string $id Идентификатор контроллера внутри административного модуля.
     * @param \yii\base\Module $module Модуль Yii, которому принадлежит контроллер.
     * @param CatalogRepository $catalog Репозиторий для загрузки актуального снимка каталога.
     * @param array<string, mixed> $config Начальные значения свойств контроллера.
     */
    public function __construct($id, $module, private readonly CatalogRepository $catalog, $config = [])
    {
        parent::__construct($id, $module, $config);
    }

    /**
     * Разрешает просмотр каталога только по GET.
     *
     * @return array<string, list<string>> Допустимые HTTP-методы для каждого действия.
     */
    protected function verbs(): array
    {
        return ['index' => ['GET']];
    }

    /**
     * Проверяет Bearer-токен из заголовка Authorization и возвращает снимок каталога.
     *
     * @return array<string, mixed> Товары, категории, акции, промокоды, продавцы и условия доставки и подарка.
     * @throws NotFoundHttpException Если доступ к каталогу отключён в настройках приложения.
     * @throws HttpError Если токен отсутствует или не совпадает с ADMIN_TOKEN.
     */
    public function actionIndex(): array
    {
        $expected = getenv('ADMIN_TOKEN');
        if ($expected === false || $expected === '') {
            throw new NotFoundHttpException();
        }

        $authorization = Yii::$app->request->headers->get('Authorization', '');
        if (!preg_match('/\ABearer +([^\s]+)\z/i', $authorization, $parts) || !hash_equals($expected, $parts[1])) {
            Yii::$app->response->headers->set('WWW-Authenticate', 'Bearer');
            throw new HttpError(401, 'unauthorized', 'Укажите действующий токен администратора.');
        }

        return $this->catalog->load()->toArray();
    }
}
