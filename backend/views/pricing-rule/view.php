<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\PricingRule $model */

use backend\assets\AppAsset;
use common\models\PricingRule;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Pricing Rule: ' . Html::encode($model->rule_type);
$this->params['breadcrumbs'][] = ['label' => 'Pricing Rules', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->rule_type) ?></h5>
        <div>
            <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm me-2']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => 'Delete this pricing rule?', 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Zone</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->zone ? $model->zone->zone_code . ' — ' . $model->zone->name : '—') ?></dd>
                    <dt class="col-sm-4">Rule Type</dt>
                    <dd class="col-sm-8"><?= Html::encode(ucfirst(str_replace('_', ' ', $model->rule_type))) ?></dd>
                    <dt class="col-sm-4">Rate</dt>
                    <dd class="col-sm-8"><?= $model->currency ?> <?= number_format((float)$model->rate, 2) ?></dd>
                    <dt class="col-sm-4">Currency</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->currency) ?></dd>
                    <dt class="col-sm-4">Min Value</dt>
                    <dd class="col-sm-8"><?= $model->min_value !== null ? number_format((float)$model->min_value, 2) : '—' ?></dd>
                    <dt class="col-sm-4">Max Value</dt>
                    <dd class="col-sm-8"><?= $model->max_value !== null ? number_format((float)$model->max_value, 2) : '—' ?></dd>
                    <dt class="col-sm-4">Active</dt>
                    <dd class="col-sm-8">
                        <span class="badge bg-<?= $model->is_active === PricingRule::IS_ACTIVE ? 'success' : 'secondary' ?>">
                            <?= $model->is_active === PricingRule::IS_ACTIVE ? 'Yes' : 'No' ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Valid From</dt>
                    <dd class="col-sm-8"><?= $model->valid_from ?: '—' ?></dd>
                    <dt class="col-sm-4">Valid Until</dt>
                    <dd class="col-sm-8"><?= $model->valid_until ?: '—' ?></dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
