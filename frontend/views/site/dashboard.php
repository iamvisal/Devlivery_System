<?php

declare(strict_types=1);

/** @var yii\web\View $this */

$this->title = 'Driver dashboard';
?>
<div class="text-center py-5">
    <h1 class="display-6 fw-bold">Driver Dashboard</h1>
    <p class="text-muted">Welcome back<?= Yii::$app->user->identity ? ', ' . Yii::$app->user->identity->username : '' ?>. Assignments and live tracking land here in Step 4.</p>
</div>
