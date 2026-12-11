<?php

declare(strict_types=1);

/**
 * Shared Footer Component — used by both frontend (customer) and backend (admin) portals.
 *
 * @var yii\web\View $this
 */

use yii\helpers\Html;

?>
<!-- =========================================================================
     SHARED FOOTER (Pinned to bottom, NO auth/logout buttons here)
     ========================================================================= -->
<footer class="kd-footer py-3 mt-auto">
    <div class="container-fluid px-3 px-lg-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>&copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->params['company']['name'] ?? 'visal Delivery') ?> · Yii2 Advanced</div>
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center gap-1">
                <span class="rounded-circle d-inline-block" style="width:7px;height:7px;background:var(--kd-green);"></span>
                <?= Yii::t('app', 'Phnom Penh Operations Online') ?>
            </span>
            <span class="font-mono">1 USD = 4,100 KHR</span>
        </div>
    </div>
</footer>
