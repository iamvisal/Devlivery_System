<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

$flashMessages = Yii::$app->session->getAllFlashes(true);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>" data-bs-theme="light">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: 'Driver sign in') ?> | DeliveryMS Driver</title>
    <?php $this->head() ?>
</head>
<body class="drv-body drv-body-blank">
<?php $this->beginBody() ?>
<div class="drv-app">
    <div class="drv-shell drv-shell-blank">
        <main class="drv-blank-main">
            <?php foreach ($flashMessages as $type => $messages): ?>
                <?php foreach ((array) $messages as $message): ?>
                    <?php
                    $alertType = match ($type) {
                        'success' => 'success',
                        'error', 'danger' => 'danger',
                        'warning' => 'warning',
                        default => 'info',
                    };
                    ?>
                    <div class="alert alert-<?= $alertType ?> alert-dismissible fade show" role="alert">
                        <?= Html::encode((string) $message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <?= $content ?>
        </main>
    </div>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
