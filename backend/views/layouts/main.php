<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-param" content="<?= Yii::$app->request->csrfParam ?>">
    <meta name="csrf-token" content="<?= Yii::$app->request->csrfToken ?>">
    <title><?= Html::encode($this->title) ?></title>
</head>
<body class="kd-admin-body d-flex flex-column min-vh-100">
<?php $this->beginBody() ?>

<?= $this->render('_topbar', [
    'portal' => 'admin',
    'brand' => Yii::t('app', 'KampuDelivery'),
    'showSidebarToggle' => true,
    'sidebarTarget' => '#adminOffcanvas',
]) ?>

<!-- =========================================================================
     MAIN CONTENT AREA — Admin Shell: Sidebar + Workspace
     ========================================================================= -->
<main id="main" class="flex-grow-1 kd-admin-shell">

    <!-- Desktop Left Sidebar (248px Dark Navy) — hidden when not logged in -->
    <?php if (!Yii::$app->user->isGuest): ?>
    <aside class="kd-sidebar d-none d-lg-flex">
        <div class="px-2 pb-3 mb-2 border-bottom border-secondary border-opacity-25">
            <div class="text-white fw-semibold small"><?= Yii::t('app', 'Phnom Penh Dispatch') ?></div>
            <div class="text-secondary" style="font-size:0.75rem;">Yii2 RBAC · Super Admin</div>
        </div>
        <nav class="flex-grow-1" id="adminSidebarNav">
            <a class="kd-sidebar-link active" onclick="kampuAdmin.setAdminSection('dispatch', this); return false;">
                <i class="bi bi-kanban"></i>
                <span data-i18n="side_dispatch"><?= Yii::t('app', 'Dispatch Queue') ?></span>
            </a>
            <a class="kd-sidebar-link" onclick="kampuAdmin.setAdminSection('map', this); return false;">
                <i class="bi bi-map"></i>
                <span data-i18n="side_map"><?= Yii::t('app', 'Live Fleet Map') ?></span>
            </a>
            <a class="kd-sidebar-link" onclick="kampuAdmin.setAdminSection('orders', this); return false;">
                <i class="bi bi-box-seam"></i>
                <span data-i18n="side_orders"><?= Yii::t('app', 'Orders') ?></span>
            </a>
            <a class="kd-sidebar-link" onclick="kampuAdmin.setAdminSection('drivers', this); return false;">
                <i class="bi bi-scooter"></i>
                <span data-i18n="side_drivers"><?= Yii::t('app', 'Drivers') ?></span>
            </a>
            <a class="kd-sidebar-link" onclick="kampuAdmin.setAdminSection('warehouses', this); return false;">
                <i class="bi bi-building"></i>
                <span data-i18n="side_warehouses"><?= Yii::t('app', 'Warehouses') ?></span>
            </a>
            <a class="kd-sidebar-link" onclick="kampuAdmin.setAdminSection('payments', this); return false;">
                <i class="bi bi-cash-stack"></i>
                <span data-i18n="side_payments"><?= Yii::t('app', 'COD & Payments') ?></span>
            </a>
        </nav>
        <div class="p-2 rounded-3 mt-auto" style="background: var(--kd-navy-muted); font-size:0.78rem;">
            <div class="d-flex align-items-center gap-2 text-white mb-1">
                <span class="rounded-circle d-inline-block" style="width:8px;height:8px;background:var(--kd-green);"></span>
                <?= Yii::t('app', 'WebSocket Live') ?>
            </div>
            <div class="text-secondary font-mono" style="font-size:0.72rem;">localhost:8080/admin</div>
        </div>
    </aside>
    <?php endif; ?>

    <!-- Admin Main Workspace -->
    <div class="flex-grow-1 p-3 p-lg-4" style="min-width: 0;">
        <!-- Mobile Sidebar Trigger + Page Heading -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div class="d-flex align-items-center gap-2">
                <button class="btn kd-btn-outline btn-sm d-lg-none px-2 py-1" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#adminOffcanvas">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <?php if (!Yii::$app->user->isGuest): ?>
                <div>
                    <h1 class="h4 fw-bold mb-0" id="adminPageTitle">
                        <?= Yii::t('app', 'Dispatch Operations Center') ?>
                    </h1>
                    <p class="text-muted small mb-0" id="adminPageSubtitle">
                        <?= Yii::t('app', 'Assign pending deliveries, monitor fleet status, and track COD reconciliation.') ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
            <?php if (!Yii::$app->user->isGuest && Yii::$app->user->can('manageOrders')): ?>
                <button type="button" class="btn kd-btn-teal btn-sm px-3 py-2" onclick="kampuAdmin.switchPortal('customer')">
                    <i class="bi bi-plus-lg me-1"></i>
                    <span data-i18n="btn_new_order"><?= Yii::t('app', 'New order') ?></span>
                </button>
            <?php endif; ?>
        </div>

        <?= $content ?>

    </div>
</main>

<?= $this->render('_footer') ?>

<!-- =========================================================================
     ADMIN MOBILE OFFCANVAS DRAWER (<lg)
     ========================================================================= -->
<?php if (!Yii::$app->user->isGuest): ?>
<div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="adminOffcanvas" style="width:260px;background:var(--kd-navy) !important;">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
        <h5 class="offcanvas-title fw-bold"><?= Yii::t('app', 'KampuDelivery Admin') ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <a href="#" class="kd-sidebar-link active" data-bs-dismiss="offcanvas"><i class="bi bi-kanban"></i> <?= Yii::t('app', 'Dispatch Queue') ?></a>
        <a href="#" class="kd-sidebar-link" data-bs-dismiss="offcanvas"><i class="bi bi-map"></i> <?= Yii::t('app', 'Live Fleet Map') ?></a>
        <a href="#" class="kd-sidebar-link" data-bs-dismiss="offcanvas"><i class="bi bi-box-seam"></i> <?= Yii::t('app', 'Orders') ?></a>
        <a href="#" class="kd-sidebar-link" data-bs-dismiss="offcanvas"><i class="bi bi-scooter"></i> <?= Yii::t('app', 'Drivers') ?></a>
        <a href="#" class="kd-sidebar-link" data-bs-dismiss="offcanvas"><i class="bi bi-building"></i> <?= Yii::t('app', 'Warehouses') ?></a>
        <a href="#" class="kd-sidebar-link" data-bs-dismiss="offcanvas"><i class="bi bi-cash-stack"></i> <?= Yii::t('app', 'COD & Payments') ?></a>
    </div>
</div>
<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
