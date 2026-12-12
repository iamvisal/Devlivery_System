<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */
/** @var array $roleOptions */

$this->title = 'Create user';
$this->params['breadcrumbs'][] = ['label' => 'User Management', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Create';

echo $this->render('_form', ['model' => $model, 'roleOptions' => $roleOptions]);