<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\RoleForm;
use common\exceptions\ValidationException;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class RoleController extends BaseController
{
    private const SYSTEM_ROLES = ['super_admin', 'admin', 'staff', 'driver'];

    protected function accessRules(): array
    {
        return [
            ['actions' => ['index'], 'allow' => true, 'roles' => ['roles.view']],
            ['actions' => ['create', 'update'], 'allow' => true, 'roles' => ['roles.manage']],
            ['actions' => ['delete'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['roles.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Roles & Permissions';
        $this->params['breadcrumbs'][] = 'Roles & Permissions';

        $auth = Yii::$app->authManager;
        $roles = array_values($auth->getRoles());
        usort($roles, static fn ($a, $b) => strcmp($a->name, $b->name));

        $permissions = array_values($auth->getPermissions());
        usort($permissions, static fn ($a, $b) => strcmp($a->name, $b->name));

        $roleData = [];
        foreach ($roles as $role) {
            $roleData[] = [
                'role' => $role,
                'permissions' => array_keys($auth->getPermissionsByRole($role->name)),
                'users' => count($auth->getUserIdsByRole($role->name)),
            ];
        }

        return $this->render('index', [
            'roleData' => $roleData,
            'permissions' => $permissions,
            'canManage' => Yii::$app->user->can('roles.manage'),
        ]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create role';
        $this->params['breadcrumbs'][] = ['label' => 'Roles', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new RoleForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->save();
                Yii::$app->session->setFlash('success', 'Role created.');
                return $this->redirect(['index']);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $form, 'permissions' => $this->permissionOptions()]);
    }

    public function actionUpdate(string $name): Response|string
    {
        $role = Yii::$app->authManager->getRole($name);
        if ($role === null) {
            throw new NotFoundHttpException('Role not found.');
        }

        $this->title = 'Edit role: ' . $role->name;
        $this->params['breadcrumbs'][] = ['label' => 'Roles', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $role->name;

        $form = new RoleForm();
        $form->initFromRole($role);
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->save();
                Yii::$app->session->setFlash('success', 'Role updated.');
                return $this->redirect(['index']);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', ['model' => $form, 'permissions' => $this->permissionOptions(), 'role' => $role]);
    }

    public function actionDelete(string $name): Response
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);
        if ($role === null) {
            throw new NotFoundHttpException('Role not found.');
        }
        if (in_array($name, self::SYSTEM_ROLES, true)) {
            Yii::$app->session->setFlash('error', 'System roles cannot be deleted.');
            return $this->redirect(['index']);
        }
        if ($auth->getUserIdsByRole($name) !== []) {
            Yii::$app->session->setFlash('error', 'Remove this role from all users before deleting it.');
            return $this->redirect(['index']);
        }

        $auth->remove($role);
        Yii::$app->cache->delete('rbac');
        Yii::$app->session->setFlash('success', 'Role deleted.');
        return $this->redirect(['index']);
    }

    /**
     * @return array<string, string>
     */
    private function permissionOptions(): array
    {
        $options = [];
        foreach (Yii::$app->authManager->getPermissions() as $permission) {
            $options[$permission->name] = $permission->description ?: $permission->name;
        }
        ksort($options);
        return $options;
    }
}
