<?php

declare(strict_types=1);

/** @var yii\web\View $this */

$this->title = 'Track your delivery | Satya Delivery';
?>
<div class="text-center py-5">
    <h1 class="display-5 fw-bold">Satya Delivery</h1>
    <p class="lead text-muted">Public package tracking. Sign in as a driver or customer to see your deliveries.</p>
    <?php if (Yii::$app->user->isGuest): ?>
        <a class="btn btn-primary btn-lg" href="<?= Yii::$app->urlManager->createUrl('/site/login') ?>">Log in</a>
    <?php else: ?>
        <a class="btn btn-primary btn-lg" href="<?= Yii::$app->urlManager->createUrl('/site/dashboard') ?>">Driver dashboard</a>
    <?php endif; ?>
</div>
