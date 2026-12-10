<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Vehicle $model */

use backend\assets\AppAsset;
use common\models\Vehicle;
use common\models\User;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Vehicle: ' . Html::encode($model->vehicle_code);
$this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->vehicle_code) ?></h5>
        <div>
            <?= Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm me-2']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => "Delete vehicle \"{$model->vehicle_code}\"?", 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Vehicle Code</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->vehicle_code) ?></dd>
                    <dt class="col-sm-4">Plate Number</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->plate_number) ?></dd>
                    <dt class="col-sm-4">Make</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->make ?? '—') ?></dd>
                    <dt class="col-sm-4">Model</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->model ?? '—') ?></dd>
                    <dt class="col-sm-4">Year</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->year ?? '—') ?></dd>
                    <dt class="col-sm-4">Vehicle Type</dt>
                    <dd class="col-sm-8"><?= Html::encode(ucfirst($model->vehicle_type ?? '—')) ?></dd>
                    <dt class="col-sm-4">Max Weight (kg)</dt>
                    <dd class="col-sm-8"><?= $model->max_weight_kg !== null ? number_format((float)$model->max_weight_kg, 2) : '—' ?></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= $model->status === Vehicle::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary' ?>">
                            <?= Vehicle::STATUS_MAP[$model->status] ?? $model->status ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
