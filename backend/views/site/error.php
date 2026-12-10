<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var int $statusCode */
/** @var \Throwable|null $exception */

use yii\helpers\Html;

$this->title = 'Error ' . ($statusCode ?? 500);
?>
<div class="text-center py-5">
    <h1 class="display-1 fw-bold text-danger"><?= $statusCode ?></h1>
    <div class="mb-4">
        <?= $exception instanceof \Throwable ? Html::encode($exception->getMessage()) : 'An unexpected error occurred.' ?>
    </div>
    <?php if ($exception instanceof \Throwable && $exception->getFile()): ?>
    <pre class="text-start small text-muted bg-light p-3 rounded mb-4"><?= Html::encode(
        $exception->getFile() . ':' . $exception->getLine() . "\n"
        . implode("\n", array_slice($exception->getTraceAsString() ? explode("\n", $exception->getTraceAsString()) : [], 0, 8))
    ) ?></pre>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= Yii::$app->homeUrl ?>">Back to dashboard</a>
</div>
