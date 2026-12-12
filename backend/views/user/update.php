<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */
/** @var array $roleOptions */
/** @var common\models\User $user */

$this->title = 'Edit user: ' . $user->username;
$this->params['breadcrumbs'][] = ['label' => 'User Management', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $user->username, 'url' => ['view', 'id' => $user->id]];
$this->params['breadcrumbs'][] = 'Edit';

echo $this->render('_form', ['model' => $model, 'roleOptions' => $roleOptions]);