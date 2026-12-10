<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var int $statusCode */
/** @var \Throwable|null $exception */

use yii\helpers\Html;

$this->title = 'Page not found | ' . ($name ?? Yii::$app->name);
?>
<div class="text-center py-5">
    <h1 class="display-1 fw-bold text-danger"><?= $statusCode ?></h1>
    <div class="mb-4">
        <?= $exception instanceof \Throwable ? Html::encode($exception->getMessage()) : 'The page you requested does not exist.' ?>
    </div>
    <a class="btn btn-primary" href="<?= Yii::$app->homeUrl ?>">Go home</a>
</div>
