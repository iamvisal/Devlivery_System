<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var Throwable|null $exception */

use yii\bootstrap5\Html;

$this->title = 'Error';
$status = $exception instanceof \yii\web\HttpException ? $exception->statusCode : 500;
$message = $exception?->getMessage() ?: 'An unexpected error occurred.';
?>
<div class="driver-login-page">
    <div class="card driver-login-card shadow-lg">
        <div class="card-body p-4 text-center">
            <div class="display-5 fw-bold text-danger mb-2"><?= (int) $status ?></div>
            <h1 class="h4">Something went wrong</h1>
            <p class="text-muted"><?= Html::encode($message) ?></p>
            <a class="btn btn-primary" href="<?= Html::encode(Yii::$app->homeUrl) ?>">Back to deliveries</a>
        </div>
    </div>
</div>
