<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;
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
<body class="d-flex flex-column h-100">
<?php $this->beginBody() ?>

<header id="header">
    <?php
    $items = [
        ['label' => 'Home', 'url' => ['/site/index']],
        ['label' => 'Track', 'url' => ['/track']],
        ['label' => 'My Jobs', 'url' => ['/driver/dashboard'], 'visible' => !Yii::$app->user->isGuest],
    ];
    if (Yii::$app->user->isGuest) {
        $items[] = ['label' => 'Login', 'url' => ['/site/login']];
    } else {
        $items[] = [
            'label' => 'Dashboard',
            'url' => ['/driver/dashboard'],
        ];
    }
    NavBar::begin([
        'brandLabel' => 'Satya Delivery',
        'brandUrl' => Yii::$app->homeUrl,
        'brandOptions' => ['class' => 'fw-bold'],
        'options' => ['class' => 'navbar-expand-md shadow-sm'],
    ]);
    echo Nav::widget(['items' => $items, 'encodeLabels' => false, 'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0']]);
    NavBar::end();
    if (!Yii::$app->user->isGuest) {
        echo '<div class="ms-auto">';
        yii\bootstrap5\ActiveForm::begin(['action' => Url::toRoute('site/logout'), 'method' => 'post']);
        echo '<button type="submit" class="btn btn-outline-secondary btn-sm">Logout (' . Html::encode((string) Yii::$app->user->identity->username) . ')</button>';
        yii\bootstrap5\ActiveForm::end();
        echo '</div>';
    }
    ?>
</header>

<main id="main" class="flex-grow-1">
    <div class="container py-4">
        <?= $content ?>
    </div>
</main>

<footer class="border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= date('Y') ?> <?= Yii::$app->params['company']['name'] ?? 'Satya Delivery' ?>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
