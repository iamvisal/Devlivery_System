<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\ProfileForm;
use common\models\PasswordForm;
use Yii;
use yii\web\Response;

class ProfileController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['profile.manage']],
        ];
    }

    public function actionIndex(): Response|string
    {
        $this->title = 'Profile & Account Settings';
        $this->params['breadcrumbs'][] = 'Profile';

        $user = Yii::$app->user->identity;
        $profileForm = new ProfileForm($user);
        $passwordForm = new PasswordForm();

        if (Yii::$app->request->isPost) {
            if (Yii::$app->request->post('ProfileForm') !== null) {
                if ($profileForm->load(Yii::$app->request->post()) && $profileForm->save()) {
                    Yii::$app->session->setFlash('success', 'Profile updated.');
                    return $this->refresh();
                }
            } elseif (Yii::$app->request->post('PasswordForm') !== null) {
                if ($passwordForm->load(Yii::$app->request->post()) && $passwordForm->save()) {
                    Yii::$app->session->setFlash('success', 'Password changed.');
                    return $this->refresh();
                }
            }
        }

        return $this->render('index', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
            'user' => $user,
        ]);
    }
}
