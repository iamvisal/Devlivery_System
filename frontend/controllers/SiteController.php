<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\DeliveryZone;
use common\models\LoginForm;
use common\models\PricingRule;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

/**
 * Site controller for the public / driver tier served at `/`.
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
                'only' => ['logout', 'dashboard'],
                'rules' => [
                    [
                        'actions' => ['logout', 'dashboard'],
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
     * Displays the public landing page (package tracking lands here in Step 4+).
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Driver / customer login.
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
            if ($role === 'driver') {
                return $this->redirect(['/driver/dashboard']);
            }
            return $this->redirect(['index']);
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Driver dashboard (Step 4+ builds it out; placeholder for now).
     */
    public function actionDashboard()
    {
        return $this->redirect(['/driver/dashboard']);
    }

    /**
     * Logs out the current user.
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->redirect(['index']);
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
