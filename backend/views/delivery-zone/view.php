<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\DeliveryZone $model */

use backend\assets\AppAsset;
use common\models\DeliveryZone;
use common\models\PricingRule;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Zone: ' . Html::encode($model->zone_code);
$this->params['breadcrumbs'][] = ['label' => 'Delivery Zones', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->zone_code) ?></h5>
        <div>
            <?= Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm me-2']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => "Delete zone \"{$model->name}\"?", 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Zone Code</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->zone_code) ?></dd>
                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->name) ?></dd>
                    <dt class="col-sm-4">Description</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->description ?? '—') ?></dd>
                    <dt class="col-sm-4">Base Fee</dt>
                    <dd class="col-sm-8"><?= $model->currency ?> <?= number_format((float)$model->base_fee, 2) ?></dd>
                    <dt class="col-sm-4">Currency</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->currency) ?></dd>
                    <dt class="col-sm-4">Min per km</dt>
                    <dd class="col-sm-8"><?= $model->min_per_km !== null ? number_format((float)$model->min_per_km, 2) : '—' ?></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= $model->status === DeliveryZone::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary' ?>">
                            <?= DeliveryZone::STATUS_MAP[$model->status] ?? $model->status ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Pricing Rules</h6>
        <?= Html::a('Add Pricing Rule', ['rule-create', 'zoneId' => $model->id], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($model->pricingRules)): ?>
            <div class="p-3 text-center text-muted small">No pricing rules defined for this zone.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rule Type</th><th>Rate</th><th>Currency</th><th>Min</th><th>Max</th><th class="text-center">Active</th><th class="text-center">Valid From</th><th class="text-center">Valid Until</th><th class="text-end" style="width: 110px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($model->pricingRules as $rule): ?>
                        <tr>
                            <td><?= Html::encode(ucfirst(str_replace('_', ' ', $rule->rule_type))) ?></td>
                            <td><?= number_format((float)$rule->rate, 2) ?></td>
                            <td><?= Html::encode($rule->currency) ?></td>
                            <td><?= $rule->min_value !== null ? number_format((float)$rule->min_value, 2) : '—' ?></td>
                            <td><?= $rule->max_value !== null ? number_format((float)$rule->max_value, 2) : '—' ?></td>
                            <td class="text-center">
                                <span class="badge bg-<?= $rule->is_active === PricingRule::IS_ACTIVE ? 'success' : 'secondary' ?>">
                                    <?= $rule->is_active === PricingRule::IS_ACTIVE ? 'Yes' : 'No' ?>
                                </span>
                            </td>
                            <td class="text-center small"><?= $rule->valid_from ?: '—' ?></td>
                            <td class="text-center small"><?= $rule->valid_until ?: '—' ?></td>
                            <td class="text-end">
                                <?= Html::a('Delete', ['rule-delete', 'id' => $rule->id], [
                                    'class' => 'btn btn-sm btn-outline-danger',
                                    'data' => ['confirm' => 'Delete this pricing rule?', 'method' => 'post'],
                                ]) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
