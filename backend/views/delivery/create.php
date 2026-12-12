<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\DeliveryForm $model */
/** @var common\models\Order $order */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Create delivery for ' . $order->order_number;
$this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['/order/index']];
$this->params['breadcrumbs'][] = ['label' => $order->order_number, 'url' => ['/order/view', 'id' => $order->id]];
$this->params['breadcrumbs'][] = 'Create delivery';

$address = $order->deliveryAddress;
?>
<div class="row g-3">
    <div class="col-lg-7">
        <?php $form = ActiveForm::begin(['options' => ['class' => 'dms-order-form']]); ?>
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Delivery details</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <?= $form->field($model, 'scheduled_at')
                            ->input('datetime-local')
                            ->hint('When the delivery should go out.') ?>
                    </div>
                    <div class="col-12">
                        <?= $form->field($model, 'remarks')->textarea(['rows' => 3, 'placeholder' => 'Instructions for the dispatcher or driver']) ?>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <?= Html::submitButton('<i class="bi bi-box-seam" aria-hidden="true"></i> Create delivery', ['class' => 'btn btn-primary', 'encode' => false]) ?>
                <?= Html::a('Cancel', ['/order/view', 'id' => $order->id], ['class' => 'btn btn-light']) ?>
            </div>
        </div>
        <?php ActiveForm::end(); ?>
    </div>

    <div class="col-lg-5">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Order summary</h2>
                <a class="dms-panel-link" href="<?= Url::to(['/order/view', 'id' => $order->id]) ?>">Open order <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="detail-label">Order</div>
                        <div class="detail-value fw-semibold"><?= Html::encode($order->order_number) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Customer</div>
                        <div class="detail-value"><?= Html::encode($order->customer?->customer_name ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Delivery address</div>
                        <div class="detail-value d-flex gap-2">
                            <i class="bi bi-geo-alt dms-muted-text" aria-hidden="true"></i>
                            <span><?= nl2br(Html::encode($address?->full_address ?? '—')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>