<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Track your delivery | Satya Delivery';
?>
<div class="text-center py-5">
    <h1 class="display-5 fw-bold">Satya Delivery</h1>
    <p class="lead text-muted">Public package tracking. Sign in as a driver to manage your jobs.</p>

    <div class="mt-4" style="max-width: 480px; margin: 0 auto">
        <form action="<?= Url::toRoute('track/index') ?>" method="get">
            <div class="input-group input-group-lg">
                <input type="text" name="t" class="form-control" placeholder="Tracking number or delivery code"
                       aria-label="Tracking number">
                <button class="btn btn-primary" type="submit">Track</button>
            </div>
        </form>
    </div>

    <?php if (Yii::$app->user->isGuest): ?>
        <div class="mt-4">
            <a class="btn btn-outline-secondary" href="<?= Yii::$app->urlManager->createUrl('/site/login') ?>">Log in</a>
        </div>
    <?php else: ?>
        <div class="mt-4">
            <a class="btn btn-outline-secondary" href="<?= Yii::$app->urlManager->createUrl('/site/dashboard') ?>">Driver dashboard</a>
        </div>
    <?php endif; ?>
</div>
