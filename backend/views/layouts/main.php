<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-bs-theme="light">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?></title>
</head>
<body class="d-flex flex-row h-100">
<?php $this->beginBody() ?>

<nav class="d-flex flex-column text-bg-dark w-25 w-lg-20 flex-shrink-0" style="min-width: 240px">
    <div class="p-3 text-white fw-bold border-bottom border-secondary">
        <span style="color: var(--bs-primary)">Admin</span> &mdash; <?= Html::encode(Yii::$app->params['company']['name'] ?? 'Satya Delivery') ?>
    </div>
    <ul class="nav nav-pills flex-column p-2 small" role="tablist">
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('site/index') ?>">Dashboard</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('customer/index') ?>">Customers</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('driver/index') ?>">Drivers</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('vehicle/index') ?>">Vehicles</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('delivery-zone/index') ?>">Zones</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('pricing-rule/index') ?>">Pricing Rules</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('order/index') ?>">Orders</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('dispatch/index') ?>">Dispatch</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('tracking/index') ?>">Live Tracking</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('payment/index') ?>">Payments</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('driver-cash-collection/index') ?>">Cash Collections</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('payway-setting/index') ?>">PayWay Settings</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white" href="<?= Url::toRoute('report/index') ?>">Reports</a>
        </li>
    </ul>
    <?php if (!Yii::$app->user->isGuest): ?>
        <?php yii\bootstrap5\ActiveForm::begin([
            'action' => Url::toRoute('site/logout'),
            'method' => 'post',
        ]); ?>
        <div class="p-2">
            <button type="submit" class="btn btn-sm btn-outline-light w-100">
                Logout (<?= Html::encode((string) Yii::$app->user->identity->username) ?>)
            </button>
        </div>
        <?php yii\bootstrap5\ActiveForm::end(); ?>
    <?php endif; ?>
</nav>

<div class="flex-grow-1 overflow-auto">
    <main class="p-4">
        <?= $content ?>
    </main>
    <footer class="text-center text-muted small py-3 border-top">
        &copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->params['company']['name'] ?? 'Satya Delivery') ?> &mdash; Admin
    </footer>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
