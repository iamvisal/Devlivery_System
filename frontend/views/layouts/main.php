<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use common\widgets\TopbarWidget;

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
<?php
$this->registerJs("try{if(window.lucide)lucide.createIcons();}catch(e){}(function(){var t=localStorage.getItem('sr-theme')||'light';document.documentElement.setAttribute('data-theme',t);document.body&&document.body.setAttribute('data-theme',t);})();", \yii\web\View::POS_END);
$this->registerJsFile('https://unpkg.com/lucide@latest', ['position' => \yii\web\View::POS_END]);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-theme="light">
<head>
    <?php $this->head() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-param" content="<?= Yii::$app->request->csrfParam ?>">
    <meta name="csrf-token" content="<?= Yii::$app->request->csrfToken ?>">
    <title><?= \yii\helpers\Html::encode($this->title) ?></title>
</head>
<body class="d-flex flex-column min-vh-100" data-theme="light" style="background:var(--bg-canvas);">
<?php $this->beginBody() ?>

<?= TopbarWidget::widget(['portal' => 'customer', 'brand' => Yii::t('app', 'visal Delivery')]) ?>

<!-- Mobile nav fallback -->
<nav class="d-md-none bg-white border-bottom">
    <div class="container py-2">
        <?php if (!Yii::$app->user->isGuest): ?>
            <a class="small text-decoration-none" href="<?= \yii\helpers\Url::to(['/driver/dashboard']) ?>">
                <i class="bi bi-bicycle me-1"></i><?= Yii::t('app', 'My Jobs') ?>
            </a>
        <?php endif; ?>
        <a class="small text-decoration-none ms-3" href="<?= \yii\helpers\Url::to(['/track']) ?>">
            <i class="bi bi-search me-1"></i><?= Yii::t('app', 'Track') ?>
        </a>
    </div>
</nav>

<main id="main" class="flex-grow-1 container py-4">
    <?= $content ?>
</main>

<?= $this->render('_footer') ?>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
