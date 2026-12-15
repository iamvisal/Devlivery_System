<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var int|null $statusCode */
/** @var \Throwable|null $exception */
/** @var string|null $name */
/** @var string|null $message */

use yii\helpers\Html;
use yii\helpers\Url;

$statusCode = (int) ($statusCode ?? (Yii::$app->response->getStatusCode() ?: 500));
$this->title = ($name ?? Yii::t('app', 'Error')) . ' | ' . Yii::$app->name;
$is404 = $statusCode === 404;
$headline = $is404 ? Yii::t('app', 'Page not found') : ($name ?? Yii::t('app', 'Something went wrong'));
$detail = $exception instanceof \Throwable ? $exception->getMessage() : ($message ?? Yii::t('app', 'An unexpected error occurred.'));
$homeUrl = Url::to(['/site/index']);
?>
<div class="row justify-content-center py-4 py-lg-5">
    <div class="col-12 col-md-10 col-lg-7 col-xl-6">
        <div class="card border-0 shadow-sm sr-card">
            <div class="card-body p-4 p-lg-5 text-center">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:72px;height:72px;background:var(--primary-50);color:var(--primary-700);font-size:1.75rem;">
                    <i class="bi <?= $is404 ? 'bi-signpost-split' : 'bi-exclamation-triangle' ?>"></i>
                </div>
                <p class="text-uppercase small fw-bold text-muted mb-2" style="letter-spacing:.08em;"><?= Html::encode(Yii::t('app', 'Error {code}', ['code' => $statusCode])) ?></p>
                <h1 class="h3 fw-bold mb-3"><?= Html::encode($headline) ?></h1>
                <p class="text-muted mb-4"><?= Html::encode($detail) ?></p>
                <a class="btn btn-primary px-4" href="<?= Html::encode($homeUrl) ?>">
                    <i class="bi bi-speedometer2 me-1"></i><?= Yii::t('app', 'Back to Dashboard') ?>
                </a>
            </div>
        </div>
    </div>
</div>
