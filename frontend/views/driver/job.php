<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery $delivery */
/** @var common\models\DeliveryAttempt[] $attempts */
/** @var ?common\models\DeliveryProof $proof */
/** @var common\models\DeliveryStatusHistory[] $history */
/** @var common\models\OrderItem[] $items */

use common\models\Delivery;
use common\models\DeliveryAttempt;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use common\widgets\TrackingTimelineWidget;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Job') . ' ' . $delivery->delivery_code;

$status = (int) $delivery->status;
$pickup = OrderAddress::find()->where(['order_id' => $delivery->order_id, 'address_type' => OrderAddress::TYPE_PICKUP])->one();
$dropoff = OrderAddress::find()->where(['order_id' => $delivery->order_id, 'address_type' => OrderAddress::TYPE_DELIVERY])->one();
?>
<style>
    .driver-wrap { max-width: 540px; margin: 0 auto; }
    .job-card { border: 1px solid var(--bs-border-color); border-radius: .9rem; margin-bottom: 1rem; }
    .job-btn { min-height: 56px; font-size: 1.05rem; }
    .addr { display: flex; gap: .75rem; padding: .75rem 0; border-bottom: 1px dashed var(--bs-border-color); }
    .addr:last-child { border-bottom: 0; }
</style>
<?php if (Yii::$app->session->hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show driver-wrap" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (Yii::$app->session->hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show driver-wrap" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php $gpsActive = in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED, Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true); ?>
<?php $gpsTitle = 'Live GPS (' . $delivery->delivery_code . ')'; ?>
<?php require __DIR__ . '/_gps.php'; ?>

<div class="driver-wrap">
    <a class="small text-decoration-none" href="<?= Url::toRoute('driver/dashboard') ?>">&larr; My jobs</a>
    <div class="d-flex align-items-center gap-2 mt-1 mb-3">
        <h1 class="h4 fw-bold mb-0 flex-grow-1"><?= Html::encode($delivery->delivery_code) ?></h1>
        <?= StatusBadgeWidget::widget(['status' => $status]) ?>
    </div>

    <!-- Next action buttons -->
    <?php if ($status === Delivery::STATUS_ASSIGNED): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/accept', ['id' => $delivery->id])]); ?>
        <button class="btn btn-success job-btn w-100 mb-3" style="min-height:48px;" type="submit">&#10003; <?= Yii::t('app', 'Accept this job') ?> <i class="bi bi-arrow-right ms-1"></i></button>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <?php if ($status === Delivery::STATUS_ACCEPTED): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/status', ['id' => $delivery->id, 'to' => Delivery::STATUS_GOING_TO_PICKUP])]); ?>
        <button class="btn btn-primary job-btn w-100 mb-3" style="min-height:48px;" type="submit">&#128708; <?= Yii::t('app', 'Heading to pickup') ?> <i class="bi bi-arrow-right ms-1"></i></button>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <?php if ($status === Delivery::STATUS_GOING_TO_PICKUP): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/status', ['id' => $delivery->id, 'to' => Delivery::STATUS_PICKED_UP])]); ?>
        <button class="btn btn-primary job-btn w-100 mb-3" style="min-height:48px;" type="submit">&#128230; <?= Yii::t('app', 'Mark picked up') ?> <i class="bi bi-arrow-right ms-1"></i></button>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <?php if ($status === Delivery::STATUS_PICKED_UP): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/status', ['id' => $delivery->id, 'to' => Delivery::STATUS_IN_TRANSIT])]); ?>
        <button class="btn btn-primary job-btn w-100 mb-3" style="min-height:48px;" type="submit">&#128661; <?= Yii::t('app', 'Start transit') ?> <i class="bi bi-arrow-right ms-1"></i></button>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <?php if ($status === Delivery::STATUS_IN_TRANSIT): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/status', ['id' => $delivery->id, 'to' => Delivery::STATUS_ARRIVED])]); ?>
        <button class="btn btn-primary job-btn w-100 mb-3" style="min-height:48px;" type="submit">&#128205; <?= Yii::t('app', 'Arrived at customer') ?> <i class="bi bi-arrow-right ms-1"></i></button>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <?php if ($status === Delivery::STATUS_ARRIVED): ?>
        <a class="btn btn-success job-btn w-100 mb-2 d-inline-flex align-items-center justify-content-center" style="min-height:48px;" href="<?= Url::toRoute('driver/proof', ['id' => $delivery->id]) ?>">
            &#128247; <?= Yii::t('app', 'Complete delivery') ?> (<?= Yii::t('app', 'Photo + Signature') ?>)
        </a>
        <a class="btn btn-outline-danger job-btn w-100 mb-3 d-inline-flex align-items-center justify-content-center" style="min-height:48px;" href="<?= Url::toRoute('driver/attempt', ['id' => $delivery->id]) ?>">
            <?= Yii::t('app', 'Record failed attempt') ?>
        </a>
    <?php endif; ?>

    <?php if (in_array($status, [Delivery::STATUS_FAILED, Delivery::STATUS_ARRIVED], true)): ?>
        <?php ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute('driver/return', ['id' => $delivery->id])]); ?>
        <div class="mb-3">
            <div class="border rounded-3 p-3">
                <div class="fw-bold mb-2"><?= Yii::t('app', 'Return to sender') ?></div>
                <select name="return[reason]" class="form-select mb-2" style="min-height: 48px">
                    <?php foreach (common\models\DeliveryReturn::REASON_MAP as $code => $label): ?>
                        <option value="<?= $code ?>"><?= Html::encode(Yii::t('app', $label)) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="return[returned_to]" class="form-control mb-2" style="min-height: 48px" placeholder="<?= Yii::t('app', 'Returned to (location)') ?>">
                <button class="btn btn-outline-dark w-100" style="min-height: 48px" type="submit"><?= Yii::t('app', 'Mark returned') ?></button>
            </div>
        </div>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

    <!-- Addresses -->
    <div class="job-card">
        <div class="card-header p-3 fw-bold"><?= Yii::t('app', 'Addresses') ?></div>
        <div class="card-body px-3 py-1">
            <div class="addr">
                <span class="text-success">&#9679;</span>
                <div>
                    <div class="fw-bold small"><?= Yii::t('app', 'Pickup') ?></div>
                    <div class="small"><?= Html::encode($pickup?->address_text ?? '—') ?></div>
                    <div class="text-muted small"><?= Html::encode($pickup?->recipient_name ?? '') ?> <?= Html::encode($pickup?->phone ?? '') ?></div>
                </div>
            </div>
            <div class="addr">
                <span class="text-danger">&#9679;</span>
                <div>
                    <div class="fw-bold small"><?= Yii::t('app', 'Dropoff') ?></div>
                    <div class="small"><?= Html::encode($dropoff?->address_text ?? '—') ?></div>
                    <div class="text-muted small"><?= Html::encode($dropoff?->recipient_name ?? '') ?> <?= Html::encode($dropoff?->phone ?? '') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order + items -->
    <div class="job-card">
        <div class="card-header p-3 fw-bold"><?= Yii::t('app', 'Order') ?></div>
        <div class="card-body p-3 small">
            <div class="row">
                <div class="col-6"><?= Yii::t('app', 'Order') ?>: <strong><?= Html::encode($delivery->order?->order_number ?? '') ?></strong></div>
                <div class="col-6"><?= Yii::t('app', 'Fee') ?>:
                    <strong>
                        <?php if (($delivery->currency ?? 'USD') === 'USD'): ?>
                            <?= MoneyDisplayWidget::widget(['amount' => (float) $delivery->fee]) ?>
                        <?php else: ?>
                            <?= number_format((float) $delivery->fee, 0) ?> <?= Html::encode($delivery->currency) ?>
                        <?php endif; ?>
                    </strong>
                </div>
            </div>
            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between border-top py-2 mt-1">
                    <span><?= Html::encode($item->product_name) ?> &times; <?= (int) $item->quantity ?></span>
                    <span class="fw-bold"><?= number_format((float) $item->line_total, 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Proof (when delivered) -->
    <?php if ($proof !== null): ?>
        <div class="job-card">
            <div class="card-header p-3 fw-bold"><?= Yii::t('app', 'Proof of delivery') ?></div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="small fw-bold text-muted mb-1"><?= Yii::t('app', 'Photo') ?></div>
                        <a href="<?= Url::toRoute('driver/proof-file', ['id' => $proof->id, 'type' => 'photo']) ?>" target="_blank">
                            <img src="<?= Url::toRoute('driver/proof-file', ['id' => $proof->id, 'type' => 'photo']) ?>" alt="<?= Html::encode(Yii::t('app', 'Delivery photo')) ?>" class="img-fluid rounded border" style="max-height: 120px">
                        </a>
                    </div>
                    <?php if ($proof->signature_path !== null): ?>
                        <div class="col-6">
                            <div class="small fw-bold text-muted mb-1"><?= Yii::t('app', 'Signature') ?></div>
                            <a href="<?= Url::toRoute('driver/proof-file', ['id' => $proof->id, 'type' => 'signature']) ?>" target="_blank">
                                <img src="<?= Url::toRoute('driver/proof-file', ['id' => $proof->id, 'type' => 'signature']) ?>" alt="<?= Html::encode(Yii::t('app', 'Signature')) ?>" class="img-fluid rounded bg-white border" style="max-height: 120px">
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-muted small mt-2"><?= Yii::$app->formatter->asDatetime($proof->recorded_at) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Attempts -->
    <?php if ($attempts !== []): ?>
        <div class="job-card">
            <div class="card-header p-3 fw-bold"><?= Yii::t('app', 'Attempts') ?></div>
            <div class="card-body p-3">
                <?php foreach ($attempts as $a): ?>
                    <div class="d-flex justify-content-between small border-bottom py-2">
                        <span class="<?= $a->outcome == DeliveryAttempt::OUTCOME_SUCCESS ? 'text-success fw-bold' : 'text-danger fw-bold' ?>">
                            <?= Html::encode(Yii::t('app', DeliveryAttempt::OUTCOME_MAP[(int) $a->outcome] ?? 'Unknown')) ?>
                        </span>
                        <span class="text-muted"><?= Yii::$app->formatter->asDatetime($a->attempted_at) ?></span>
                    </div>
                    <?php if ($a->note): ?><div class="small text-muted pb-2"><?= Html::encode($a->note) ?></div><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Status history (shared timeline widget) -->
    <div class="job-card">
        <div class="card-header p-3 fw-bold"><?= Yii::t('app', 'Status history') ?></div>
        <div class="card-body p-3">
            <?php
            $tlSteps = [];
            foreach ($history as $h) {
                $tlSteps[] = [
                    'label' => Delivery::STATUS_MAP[(int) $h->new_status] ?? Yii::t('app', 'Unknown'),
                    'at' => $h->changed_at,
                    'status' => (int) $h->new_status,
                ];
            }
            if ($history === [] || (int) end($history)->new_status !== (int) $delivery->status) {
                $tlSteps[] = [
                    'label' => Delivery::STATUS_MAP[(int) $delivery->status] ?? Yii::t('app', 'Unknown'),
                    'at' => $delivery->updated_at ?? $delivery->created_at,
                    'status' => (int) $delivery->status,
                ];
            }
            ?>
            <?= TrackingTimelineWidget::widget([
                'steps' => $tlSteps,
                'title' => Yii::t('app', 'Status timeline'),
            ]) ?>
        </div>
    </div>
</div>
