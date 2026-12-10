<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\PricingRule $model */
/** @var common\models\DeliveryZone[] $zones */

use backend\assets\AppAsset;
use common\models\DeliveryZone;
use common\models\PricingRule;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;

AppAsset::register($this);
$this->title = 'Create Pricing Rule';
$this->params['breadcrumbs'][] = ['label' => 'Pricing Rules', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'rule-form']); ?>

        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'zone_id')->dropDownList(
                    ArrayHelper::map($zones, 'id', function ($z) {
                        return $z->zone_code . ' — ' . $z->name . ' (' . $z->currency . ')';
                    }),
                    ['prompt' => 'Select zone']
                ) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'rule_type')->dropDownList([
                    PricingRule::TYPE_BASE_FEE => 'Base Fee',
                    PricingRule::TYPE_PER_KM => 'Per-KM',
                    PricingRule::TYPE_TIME => 'Time / Hour',
                    PricingRule::TYPE_VOLUME => 'Weight / Volume',
                ], ['prompt' => 'Select rule type']) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'rate')->textInput(['step' => 'any']) ?></div>
            <div class="col-md-4">
                <?= $form->field($model, 'currency')->dropDownList(DeliveryZone::CURRENCIES, ['prompt' => 'Currency']) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'min_value')->textInput(['step' => 'any', 'placeholder' => 'min']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'max_value')->textInput(['step' => 'any', 'placeholder' => 'max']) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'valid_from')->textInput(['type' => 'date']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'valid_until')->textInput(['type' => 'date']) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'is_active')->dropDownList([0 => 'Inactive', 10 => 'Active'], ['prompt' => 'Active?']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Create Rule', ['class' => 'btn btn-primary', 'name' => 'rule-button']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
