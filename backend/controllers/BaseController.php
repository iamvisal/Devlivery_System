<?php

declare(strict_types=1);

namespace backend\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Shared controller behaviour for the internal back office.
 */
abstract class BaseController extends Controller
{
    public $layout = 'main';

    /**
     * Page title used by views that do not set their own.
     */
    public string $title = '';

    /**
     * View params (e.g. breadcrumbs) collected by controller actions.
     */
    public array $params = [];

    /**
     * Bridge controller-level title/params onto the view before rendering.
     */
    public function render($view, $params = []): string
    {
        if ($this->title !== '') {
            $this->view->title = $this->title;
        }
        $this->view->params = array_merge($this->view->params, $this->params);

        return parent::render($view, $params);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => $this->accessRules(),
            ],
        ];
    }

    /**
     * @return array AccessControl rules; each controller declares its own
     * permission mapping.
     */
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['@']],
        ];
    }

    /**
     * @template T of \yii\db\ActiveRecord
     * @param class-string<T> $class
     * @return T
     */
    protected function findModel(string $class, int|string $id): mixed
    {
        $model = $class::findOne(['id' => $id]);
        if ($model === null) {
            throw new NotFoundHttpException('The requested record does not exist.');
        }
        return $model;
    }

    /**
     * Translate service-layer exceptions into a single flash message.
     */
    protected function flashError(\Throwable $e): void
    {
        if ($e instanceof \common\exceptions\ValidationException) {
            Yii::$app->session->setFlash('error', $e->getFirstError());
            return;
        }
        Yii::$app->session->setFlash('error', $e->getMessage());
    }
}
