<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\RoleForm $model */
/** @var array $permissions */
/** @var yii\rbac\Role $role */

$this->title = 'Edit role: ' . $role->name;
echo $this->render('_form', ['model' => $model, 'permissions' => $permissions, 'role' => $role]);
