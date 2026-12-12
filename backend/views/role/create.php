<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\RoleForm $model */
/** @var array $permissions */

$this->title = 'Create role';
echo $this->render('_form', ['model' => $model, 'permissions' => $permissions, 'role' => null]);
