<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use common\widgets\TopbarWidget;

AppAsset::register($this);

$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.googleapis.com']);
$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous']);
$this->registerLinkTag([
    'rel' => 'stylesheet',
    'href' => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Kantumruy+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
]);
$this->registerLinkTag(['rel' => 'stylesheet', 'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css']);
$this->registerJs("try{if(window.lucide)lucide.createIcons();}catch(e){}", \yii\web\View::POS_END);
$this->registerJsFile('https://unpkg.com/lucide@latest', ['position' => \yii\web\View::POS_END]);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <?php $this->head() ?>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-param" content="<?= Yii::$app->request->csrfParam ?>">
    <meta name="csrf-token" content="<?= Yii::$app->request->csrfToken ?>">
    <title><?= \yii\helpers\Html::encode($this->title) ?></title>
</head>
<body class="d-flex flex-column min-vh-100 sr-public-body">
<?php $this->beginBody() ?>

<?= TopbarWidget::widget(['portal' => 'customer', 'brand' => Yii::t('app', 'visal Delivery')]) ?>

<nav class="d-md-none sr-mobile-nav border-bottom">
    <div class="container-xl px-3 py-2 d-flex gap-3 flex-wrap">
        <a class="small text-decoration-none fw-semibold" href="<?= \yii\helpers\Url::to(['/site/index']) ?>">
            <i class="bi bi-house me-1"></i><?= Yii::t('app', 'Home') ?>
        </a>
        <?php if (!Yii::$app->user->isGuest): ?>
            <a class="small text-decoration-none fw-semibold" href="<?= \yii\helpers\Url::to(['/driver/dashboard']) ?>">
                <i class="bi bi-bicycle me-1"></i><?= Yii::t('app', 'My Jobs') ?>
            </a>
            <a class="small text-decoration-none fw-semibold" href="<?= \yii\helpers\Url::to(['/customer/dashboard']) ?>">
                <i class="bi bi-person me-1"></i><?= Yii::t('app', 'My account') ?>
            </a>
        <?php else: ?>
            <a class="small text-decoration-none fw-semibold" href="<?= \yii\helpers\Url::to(['/customer-auth/login']) ?>">
                <i class="bi bi-box-arrow-in-right me-1"></i><?= Yii::t('app', 'Login') ?>
            </a>
        <?php endif; ?>
        <a class="small text-decoration-none fw-semibold" href="<?= \yii\helpers\Url::to(['/track']) ?>">
            <i class="bi bi-search me-1"></i><?= Yii::t('app', 'Track') ?>
        </a>
    </div>
</nav>

<main id="main" class="flex-grow-1">
    <div class="container-xl px-3 px-lg-4 py-4 py-lg-5">
        <?= $content ?>
    </div>
</main>

<footer class="mt-auto">
    <?= $this->render('_footer') ?>
</footer>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>

