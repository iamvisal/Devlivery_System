<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\UserForm;
use common\exceptions\ValidationException;
use common\models\User;
use common\services\UserService;
use Yii;
use yii\web\Response;

class UserController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['users.view']],
            ['actions' => ['create', 'update'], 'allow' => true, 'roles' => ['users.manage']],
            ['actions' => ['delete'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['users.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'User Management';
        $this->params['breadcrumbs'][] = ['label' => 'Users'];

        $search = new User();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $user = $this->findModel(User::class, $id);
        $this->title = 'User: ' . $user->username;
        $this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $user->username;

        return $this->render('view', ['model' => $user]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create user';
        $this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new UserForm();
        $roleOptions = $this->roleOptions();

        if ($form->load(Yii::$app->request->post())) {
            if (!array_key_exists($form->role, $roleOptions)) {
                $form->addError('role', 'You are not permitted to assign this role.');
            } elseif ($form->validate()) {
                try {
                    $user = $form->save();
                    Yii::$app->session->setFlash('success', 'User "' . $user->username . '" created.');
                    return $this->redirect(['view', 'id' => $user->id]);
                } catch (ValidationException $e) {
                    $form->addErrors($e->errors);
                } catch (\Throwable $e) {
                    $this->flashError($e);
                }
            }
        }

        return $this->render('create', ['model' => $form, 'roleOptions' => $roleOptions]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $user = $this->findModel(User::class, $id);
        if ($user->hasRole('super_admin') && !Yii::$app->user->can('roles.manage')) {
            throw new \yii\web\ForbiddenHttpException('Only a Super Admin can modify a Super Admin account.');
        }
        $this->title = 'Edit user: ' . $user->username;
        $this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
        $this->params['breadcrumbs'][] = ['label' => $user->username, 'url' => ['view', 'id' => $user->id]];
        $this->params['breadcrumbs'][] = 'Edit';

        $form = new UserForm();
        $form->initFromUser($user);
        $roleOptions = $this->roleOptions();

        if ($form->load(Yii::$app->request->post())) {
            if (!array_key_exists($form->role, $roleOptions)) {
                $form->addError('role', 'You are not permitted to assign this role.');
            } elseif ($form->validate()) {
                try {
                    $saved = $form->save();
                    Yii::$app->session->setFlash('success', 'User updated.');
                    return $this->redirect(['view', 'id' => $saved->id]);
                } catch (ValidationException $e) {
                    $form->addErrors($e->errors);
                } catch (\Throwable $e) {
                    $this->flashError($e);
                }
            }
        }

        return $this->render('update', ['model' => $form, 'roleOptions' => $roleOptions, 'user' => $user]);
    }

    public function actionDelete(int $id): Response
    {
        $user = $this->findModel(User::class, $id);
        if ($user->hasRole('super_admin') && !Yii::$app->user->can('roles.manage')) {
            throw new \yii\web\ForbiddenHttpException('Only a Super Admin can delete a Super Admin account.');
        }
        try {
            (new UserService())->softDelete($user);
            Yii::$app->session->setFlash('success', 'User deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }

    /**
     * Only a super admin may create another super admin.
     */
    private function roleOptions(): array
    {
        $options = UserService::ASSIGNABLE_ROLES;
        if (!Yii::$app->user->can('roles.manage')) {
            unset($options['super_admin']);
        }
        return $options;
    }
}
