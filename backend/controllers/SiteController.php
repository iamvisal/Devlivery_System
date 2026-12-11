<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\LoginForm;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 * Site controller for the admin tier served at `/admin`.
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['index', 'logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Admin dashboard.
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Staff login. Only staff roles (super_admin, dispatcher, accountant)
     * may sign into `/admin`. Drivers and customers are rejected with a
     * translated error message.
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['index']);
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $user = $model->getUser();
            $role = $user !== null ? $user->getRoleName() : null;
            if (!in_array($role, ['super_admin', 'dispatcher', 'accountant'], true)) {
                // Reject non-staff roles: driver/customer cannot sign into admin.
                Yii::$app->user->logout();
                $model->addError('password', Yii::t('app', 'Drivers and dispatchers are not allowed to sign in to the admin panel.'));
                $model->password = '';
                return $this->render('login', ['model' => $model]);
            }

            return $this->redirect(['index']);
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Logs out the current user.
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->redirect(['login']);
    }

    /**
     * Displays the error page.
     */
    public function actionError()
    {
        return $this->render(
            'error',
            [
                'name' => Yii::$app->name,
                'statusCode' => Yii::$app->response->getStatusCode(),
                'exception' => Yii::$app->getErrorHandler()->exception,
            ]
        );
    }
}
