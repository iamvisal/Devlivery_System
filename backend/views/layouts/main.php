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
    <title><?= Html::encode($this->title) ?></title>
</head>
<body class="kd-admin-body">
<?php $this->beginBody() ?>

<!-- Top Sticky Switcher Bar -->
<header class="kd-topbar px-3 py-2">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <!-- Left: Brand + Active Route -->
        <div class="d-flex align-items-center gap-2">
            <a href="<?= Url::to(['/site/index']) ?>" class="kd-brand-mark" onclick="return false;">
                <span class="kd-brand-badge"><i class="bi bi-box-seam-fill"></i></span>
                <span><?= Yii::t('app', 'Admin') ?></span>
                <span class="fw-normal text-secondary d-none d-xl-inline" style="font-size: 0.8rem;">Logistics Suite</span>
            </a>
            <span id="activeRouteBadge" class="kd-route-pill font-mono-tabular d-none d-md-inline-block">
                <?= Yii::$app->request->getUrl() ?>
            </span>
        </div>

        <!-- Right: Language & Currency Toggles -->
        <div class="d-flex align-items-center gap-2">
            <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Language toggle') ?>">
                <button type="button" class="kd-toggle-btn active font-mono-tabular" id="langBtnEn"
                        onclick="kampuAdmin.setLanguage('en')">EN</button>
                <button type="button" class="kd-toggle-btn font-mono-tabular" id="langBtnKm"
                        onclick="kampuAdmin.setLanguage('km')">ខ្មែរ</button>
            </div>
            <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Currency toggle') ?>">
                <button type="button" class="kd-toggle-btn active font-mono-tabular" id="currBtnUsd"
                        onclick="kampuAdmin.setCurrency('USD')">USD $</button>
                <button type="button" class="kd-toggle-btn font-mono-tabular" id="currBtnKhr"
                        onclick="kampuAdmin.setCurrency('KHR')">KHR ៛</button>
            </div>
            <?php if (!Yii::$app->user->isGuest): ?>
                <div class="d-flex align-items-center gap-2 border-start border-secondary-subtle ps-2">
                    <span class="small text-white-70 me-1 d-none d-sm-inline">
                        <?= Html::encode((string) (Yii::$app->user->identity->username ?? '-')) ?>
                    </span>
                    <?php ActiveForm::begin([
                        'action' => Url::toRoute('site/logout'),
                        'method' => 'post',
                        'options' => ['class' => 'd-inline'],
                    ]); ?>
                    <button type="submit" class="btn btn-sm btn-outline-light kd-topbar-logout">
                        <i class="bi bi-box-arrow-right me-1 d-none d-sm-inline"></i>
                        <?= Yii::t('app', 'Logout') ?>
                    </button>
                    <?php ActiveForm::end(); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Admin Shell: Sidebar + Workspace -->
<section class="kd-admin-shell">
    <div class="kd-admin-workspace">
        <!-- Desktop Sidebar -->
        <aside class="kd-sidebar">
        <div class="kd-nav-section-label" data-i18n="nav_operations"><?= Yii::t('app', 'Operations') ?></div>
        <?php if (Yii::$app->user->can('viewLiveTracking')): ?>
            <a class="kd-sidebar-link" data-admin-view="tracking" href="<?= Url::toRoute('tracking/index') ?>">
                <span>
                    <i class="bi bi-map me-2"></i>
                    <span data-i18n="nav_tracking"><?= Yii::t('app', 'Live Tracking') ?></span>
                </span>
            </a>
        <?php endif; ?>
        <?php if (Yii::$app->user->can('dispatchDeliveries')): ?>
            <a class="kd-sidebar-link active" data-admin-view="dispatch" href="<?= Url::toRoute('dispatch/index') ?>">
                <span>
                    <i class="bi bi-broadcast me-2"></i>
                    <span data-i18n="nav_dispatch"><?= Yii::t('app', 'Dispatch Center') ?></span>
                </span>
                <span class="badge bg-warning-subtle text-dark font-mono-tabular" id="sidebarPendingBadge">0</span>
            </a>
        <?php endif; ?>

        <div class="kd-nav-section-label mt-3" data-i18n="nav_management"><?= Yii::t('app', 'Management') ?></div>
        <?php if (Yii::$app->user->can('manageCustomers')): ?>
            <a class="kd-sidebar-link" data-admin-view="customers" href="<?= Url::toRoute('customer/index') ?>">
                <span><i class="bi bi-people me-2"></i><span data-i18n="nav_customers"><?= Yii::t('app', 'Customers') ?></span></span>
            </a>
        <?php endif; ?>
        <?php if (Yii::$app->user->can('manageOrders')): ?>
            <a class="kd-sidebar-link" data-admin-view="orders" href="<?= Url::toRoute('order/index') ?>">
                <span><i class="bi bi-receipt me-2"></i><span data-i18n="nav_orders"><?= Yii::t('app', 'Orders') ?></span></span>
            </a>
        <?php endif; ?>
        <?php if (Yii::$app->user->can('manageUsers')): ?>
            <a class="kd-sidebar-link" data-admin-view="drivers" href="<?= Url::toRoute('driver/index') ?>">
                <span><i class="bi bi-bicycle me-2"></i><span data-i18n="nav_drivers"><?= Yii::t('app', 'Drivers') ?></span></span>
            </a>
            <a class="kd-sidebar-link" data-admin-view="vehicles" href="<?= Url::toRoute('vehicle/index') ?>">
                <span><i class="bi bi-truck me-2"></i><span data-i18n="nav_vehicles"><?= Yii::t('app', 'Vehicles') ?></span></span>
            </a>
            <a class="kd-sidebar-link" data-admin-view="zones" href="<?= Url::toRoute('delivery-zone/index') ?>">
                <span><i class="bi bi-geo-alt me-2"></i><span data-i18n="nav_zones"><?= Yii::t('app', 'Zones') ?></span></span>
            </a>
            <a class="kd-sidebar-link" data-admin-view="pricing" href="<?= Url::toRoute('pricing-rule/index') ?>">
                <span><i class="bi bi-calculator me-2"></i><span data-i18n="nav_pricing"><?= Yii::t('app', 'Pricing Rules') ?></span></span>
            </a>
        <?php endif; ?>

        <div class="kd-nav-section-label mt-3" data-i18n="nav_finance"><?= Yii::t('app', 'Finance & Config') ?></div>
        <?php if (Yii::$app->user->can('managePayments')): ?>
            <a class="kd-sidebar-link" data-admin-view="reconciliation" href="<?= Url::toRoute('payment/index') ?>">
                <span><i class="bi bi-cash-coin me-2"></i><span data-i18n="nav_reconcile"><?= Yii::t('app', 'Cash & KHQR') ?></span></span>
            </a>
        <?php endif; ?>
        <?php if (Yii::$app->user->can('reconcileDriverCash')): ?>
            <a class="kd-sidebar-link" data-admin-view="cash-collections" href="<?= Url::toRoute('driver-cash-collection/index') ?>">
                <span><i class="bi bi-cash me-2"></i><span data-i18n="nav_cash"><?= Yii::t('app', 'Cash Collections') ?></span></span>
            </a>
        <?php endif; ?>
        <?php if (Yii::$app->user->can('managePaywaySettings')): ?>
            <a class="kd-sidebar-link" data-admin-view="payway" href="<?= Url::toRoute('payway-setting/index') ?>">
                <span><i class="bi bi-wallet2 me-2"></i><span data-i18n="nav_payway"><?= Yii::t('app', 'PayWay Settings') ?></span></span>
            </a>
        <?php endif; ?>

        <div class="kd-nav-section-label mt-3" data-i18n="nav_analytics"><?= Yii::t('app', 'Analytics') ?></div>
        <?php if (Yii::$app->user->can('viewFinancialReports') || Yii::$app->user->can('viewLiveTracking')): ?>
            <a class="kd-sidebar-link" data-admin-view="dashboard" href="<?= Url::toRoute('site/index') ?>">
                <span><i class="bi bi-speedometer2 me-2"></i><span data-i18n="nav_dashboard"><?= Yii::t('app', 'Dashboard') ?></span></span>
            </a>
            <a class="kd-sidebar-link" data-admin-view="reports" href="<?= Url::toRoute('report/index') ?>">
                <span><i class="bi bi-graph-up me-2"></i><span data-i18n="nav_reports"><?= Yii::t('app', 'Reports') ?></span></span>
            </a>
        <?php endif; ?>

        <div class="kd-nav-section-label mt-3" data-i18n="nav_system"><?= Yii::t('app', 'System') ?></div>
        <?php if (Yii::$app->user->can('manageSettings') || Yii::$app->user->can('viewAuditLogs')): ?>
            <a class="kd-sidebar-link" data-admin-view="system" href="#">
                <span><i class="bi bi-gear me-2"></i><span data-i18n="nav_system"><?= Yii::t('app', 'System') ?></span></span>
            </a>
        <?php endif; ?>
    </aside>
    </div>

    <!-- Main Admin Content -->
    <main class="kd-admin-main">
        <!-- Mobile Sidebar Trigger + Page Heading -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-default-waybill d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#mobileAdminSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1 class="h5 fw-bold mb-0" id="adminPageTitle"><?= Yii::t('app', 'Dashboard') ?></h1>
                    <div class="small text-muted" id="adminPageSubtitle"><?= Yii::$app->params['company']['name'] ?? 'visal Delivery' ?> &middot; Admin</div>
                </div>
            </div>
            <?php if (!Yii::$app->user->isGuest && Yii::$app->user->can('manageOrders')): ?>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-default-waybill" onclick="kampuAdmin.setLanguage(kampuAdmin.lang === 'en' ? 'km' : 'en')">
                        <i class="bi bi-translate me-1"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?= $content ?>

    </main>
</section>

<!-- Mobile Admin Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileAdminSidebar" style="width: 260px;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold"><?= Yii::t('app', 'Admin') ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <nav class="nav flex-column">
            <a class="kd-sidebar-link" data-bs-dismiss="offcanvas" href="<?= Url::toRoute('dispatch/index') ?>">
                <i class="bi bi-broadcast me-2"></i><?= Yii::t('app', 'Dispatch Center') ?>
            </a>
            <a class="kd-sidebar-link" data-bs-dismiss="offcanvas" href="<?= Url::toRoute('order/index') ?>">
                <i class="bi bi-receipt me-2"></i><?= Yii::t('app', 'Orders') ?>
            </a>
            <a class="kd-sidebar-link" data-bs-dismiss="offcanvas" href="<?= Url::toRoute('driver/index') ?>">
                <i class="bi bi-bicycle me-2"></i><?= Yii::t('app', 'Drivers') ?>
            </a>
            <a class="kd-sidebar-link" data-bs-dismiss="offcanvas" href="<?= Url::toRoute('customer/index') ?>">
                <i class="bi bi-people me-2"></i><?= Yii::t('app', 'Customers') ?>
            </a>
            <a class="kd-sidebar-link" data-bs-dismiss="offcanvas" href="<?= Url::toRoute('payment/index') ?>">
                <i class="bi bi-cash-coin me-2"></i><?= Yii::t('app', 'Cash & KHQR') ?>
            </a>
        </nav>
    </div>
    <div class="border-top p-3 mt-auto">
        <?php if (!Yii::$app->user->isGuest): ?>
            <div class="small text-muted fw-semibold mb-1">
                <?= Html::encode((string) (Yii::$app->user->identity->username ?? '-')) ?>
            </div>
            <?php ActiveForm::begin([
                'action' => Url::toRoute('site/logout'),
                'method' => 'post',
                'options' => ['class' => 'd-block'],
            ]); ?>
            <button type="submit" class="btn btn-sm btn-outline-secondary w-100">
                <?= Yii::t('app', 'Logout') ?>
            </button>
            <?php ActiveForm::end(); ?>
        <?php endif; ?>
</div>
</div>

<footer class="border-top mt-auto">
    <div class="p-3">
        <div class="text-center text-muted small">
            &copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->params['company']['name'] ?? 'visal Delivery') ?> &mdash; Admin
        </div>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
