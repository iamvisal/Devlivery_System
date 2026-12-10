<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;
use yii\helpers\Url;

AppAsset::register($this);

// Register Google Fonts (Plus Jakarta Sans, Kantumruy Pro, JetBrains Mono)
$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.googleapis.com']);
$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous']);
$this->registerLinkTag([
    'rel' => 'stylesheet',
    'href' => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Kantumruy+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
]);
$this->registerLinkTag(['rel' => 'stylesheet', 'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css']);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-bs-theme="light">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?></title>
</head>
<body class="d-flex flex-column min-vh-100">
<?php $this->beginBody() ?>

<!-- Top Sticky Switcher Bar (customer portal navbar) -->
<header class="kd-topbar px-3 py-2">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <!-- Left: Brand -->
        <div class="d-flex align-items-center gap-2">
            <a href="<?= Url::to(['/site/index']) ?>" class="kd-brand-mark" onclick="return false;">
                <span class="kd-brand-badge"><i class="bi bi-box-seam-fill"></i></span>
                <span><?= Yii::t('app', 'visal Delivery') ?></span>
            </a>
        </div>

        <!-- Center: Nav links -->
        <nav class="d-none d-md-flex align-items-center gap-2" id="customerNav">
            <a class="kd-portal-btn <?= $this->context->id === 'site' && $this->context->action->id === 'index' ? 'active' : '' ?>"
               href="<?= Url::to(['/site/index']) ?>">
                <i class="bi bi-house me-1"></i><span><?= Yii::t('app', 'Home') ?></span>
            </a>
            <a class="kd-portal-btn" href="<?= Url::to(['/track']) ?>">
                <i class="bi bi-search me-1"></i><span><?= Yii::t('app', 'Track') ?></span>
            </a>
            <?php if (!Yii::$app->user->isGuest): ?>
                <a class="kd-portal-btn" href="<?= Url::to(['/driver/dashboard']) ?>">
                    <i class="bi bi-bicycle me-1"></i><span><?= Yii::t('app', 'My Jobs') ?></span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Right: Language & Currency + Login/Logout -->
        <div class="d-flex align-items-center gap-2">
            <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Language toggle') ?>">
                <button type="button" class="kd-toggle-btn active font-mono-tabular" id="langBtnEn"
                        onclick="kampu.setLanguage('en')">EN</button>
                <button type="button" class="kd-toggle-btn font-mono-tabular" id="langBtnKm"
                        onclick="kampu.setLanguage('km')">ខ្មែរ</button>
            </div>
            <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Currency toggle') ?>">
                <button type="button" class="kd-toggle-btn active font-mono-tabular" id="currBtnUsd"
                        onclick="kampu.setCurrency('USD')">USD $</button>
                <button type="button" class="kd-toggle-btn font-mono-tabular" id="currBtnKhr"
                        onclick="kampu.setCurrency('KHR')">KHR ៛</button>
            </div>

            <?php if (Yii::$app->user->isGuest): ?>
                <a class="btn btn-sm btn-default-waybill" href="<?= Url::to(['/site/login']) ?>">
                    <?= Yii::t('app', 'Log in') ?>
                </a>
            <?php else: ?>
                <?php ActiveForm::begin([
                    'action' => Url::toRoute('site/logout'),
                    'method' => 'post',
                    'options' => ['class' => 'd-inline'],
                ]); ?>
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <?= Yii::t('app', 'Logout') ?> (<?= Html::encode((string) Yii::$app->user->identity->username) ?>)
                </button>
                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Mobile nav fallback -->
<nav class="d-md-none bg-white border-bottom">
    <div class="container py-2">
        <?php if (!Yii::$app->user->isGuest): ?>
            <a class="small text-decoration-none" href="<?= Url::to(['/driver/dashboard']) ?>">
                <i class="bi bi-bicycle me-1"></i><?= Yii::t('app', 'My Jobs') ?>
            </a>
        <?php endif; ?>
        <a class="small text-decoration-none ms-3" href="<?= Url::to(['/track']) ?>">
            <i class="bi bi-search me-1"></i><?= Yii::t('app', 'Track') ?>
        </a>
    </div>
</nav>

<main id="main" class="flex-grow-1 container py-4">
    <?= $content ?>
</main>

<footer class="border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= date('Y') ?> <?= Yii::$app->params['company']['name'] ?? 'visal Delivery' ?>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
