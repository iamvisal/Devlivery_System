<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);

$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.googleapis.com']);
$this->registerLinkTag(['rel' => 'preconnect', 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous']);
$this->registerLinkTag(['rel' => 'stylesheet', 'href' => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Kantumruy+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap']);
$this->registerLinkTag(['rel' => 'stylesheet', 'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css']);
$this->registerJsFile('https://unpkg.com/lucide@latest', ['position' => \yii\web\View::POS_END]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js', ['position' => \yii\web\View::POS_END]);
$this->registerCssFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
$this->registerJsFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', ['position' => \yii\web\View::POS_END]);
$this->registerJs("try{if(window.lucide)lucide.createIcons();}catch(e){}", \yii\web\View::POS_END);

$adminSections = [
    'dispatch'   => ['label' => 'Dispatch Queue', 'icon' => 'bi-kanban',    'route' => 'dispatch/index'],
    'map'        => ['label' => 'Live Fleet Map', 'icon' => 'bi-map',      'route' => 'tracking/index'],
    'orders'     => ['label' => 'Orders', 'icon' => 'bi-box-seam',         'route' => 'order/index'],
    'drivers'    => ['label' => 'Drivers', 'icon' => 'bi-scooter',         'route' => 'driver/index'],
    'warehouses' => ['label' => 'Delivery Zones', 'icon' => 'bi-building',     'route' => 'delivery-zone/index'],
    'payments'   => ['label' => 'COD & Payments', 'icon' => 'bi-cash-stack', 'route' => 'report/payments'],
    'reports'    => ['label' => 'Reports', 'icon' => 'bi-graph-up',        'route' => 'report/index'],
];
$ctrlId = Yii::$app->controller ? Yii::$app->controller->id : '';
$pageTitle = $this->params['pageTitle'] ?? ($this->title !== '' ? $this->title : 'Operations Dashboard');
$pageSubtitle = $this->params['pageSubtitle'] ?? 'Real-time Phnom Penh delivery operations.';
$newOrderFormUrl = Url::to(['order/create']);
$newOrderFormId = 'admin-new-order-form';
$user = Yii::$app->user->identity;
$isGuest = Yii::$app->user->isGuest;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <?php $this->head() ?>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= Html::encode($this->title) ?></title>
    <meta name="csrf-token" content="<?= Yii::$app->request->getCsrfToken() ?>">
</head>
<body class="kampu-admin-body d-flex flex-column min-vh-100">
<?php $this->beginBody() ?>

<div class="sr-admin-shell flex-grow-1<?= $isGuest ? ' is-guest' : '' ?>">
    <?php if (!$isGuest): ?>
    <aside class="sr-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="srSidebar" aria-labelledby="srSidebarLabel">
        <div class="offcanvas-header d-lg-none border-bottom">
            <a class="sr-brand text-decoration-none" id="srSidebarLabel" href="<?= Url::to(['site/index']) ?>">
                <span class="sr-brand-mark">SR</span>
                <span>SwiftRoute</span>
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#srSidebar" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0 p-lg-0">
            <div class="d-none d-lg-flex align-items-center justify-content-between gap-2 px-0 mb-1">
                <a class="sr-brand text-decoration-none" href="<?= Url::to(['site/index']) ?>">
                    <span class="sr-brand-mark">SR</span>
                    <span>SwiftRoute</span>
                </a>
            </div>
            <div class="sr-nav-group px-3 px-lg-0 pt-3 pt-lg-0">
                <div class="sr-nav-label">Operations</div>
                <?php foreach ($adminSections as $key => $sec): ?>
                    <?php $isActive = $sec['route'] && str_starts_with($sec['route'], $ctrlId . '/'); ?>
                    <a class="sr-nav-item <?= $isActive ? 'active' : '' ?>" href="<?= $sec['route'] ? Url::to([$sec['route']]) : '#' ?>">
                        <i class="bi <?= Html::encode($sec['icon']) ?>"></i>
                        <span><?= Html::encode($sec['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="sr-status-card mt-auto">
                <div class="sr-status-row"><span class="sr-dot"></span><span>WebSocket Live</span></div>
                <div class="sr-status-meta mono">localhost:8080/admin</div>
            </div>
        </div>
    </aside>
    <?php endif; ?>

    <main class="sr-main d-flex flex-column min-w-0 flex-grow-1" id="main-content">
        <header class="sr-topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <?php if (!$isGuest): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#srSidebar" aria-controls="srSidebar" aria-label="<?= Yii::t('app', 'Open menu') ?>">
                    <i class="bi bi-list"></i>
                </button>
                <?php endif; ?>
                <div style="font-size:13px;color:var(--text-muted);min-width:0;" class="d-none d-sm-block text-truncate">Phnom Penh Dispatch / <span style="color:var(--text-secondary);font-weight:500;"><?= Html::encode($pageTitle) ?></span></div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end ms-auto">
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Language toggle') ?>" style="background:#F1F5F9;border-color:#E2E8F0;">
                    <button type="button" class="kd-toggle-btn active font-mono" id="langEnBtn" onclick="kampu.setLanguage('en')">EN</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="langKmBtn" onclick="kampu.setLanguage('km')">ខ្មែរ</button>
                </div>
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Currency toggle') ?>">
                    <button type="button" class="kd-toggle-btn active font-mono" id="curUsdBtn" onclick="kampu.setCurrency('USD')">USD $</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="curKhrBtn" onclick="kampu.setCurrency('KHR')">KHR ៛</button>
                </div>
                <?php if (!$isGuest): ?>
                <span class="sr-role-badge">Super Admin</span>
                    <span class="sr-user-chip d-none d-md-inline" title="<?= Html::encode($user->username ?? 'Admin') ?>">
                        <span class="sr-user-avatar" aria-hidden="true"><?= Html::encode(mb_strtoupper(mb_substr($user->username ?? 'A', 0, 1))) ?></span>
                        <span class="text-truncate"><?= Html::encode($user->username ?? 'Admin') ?></span>
                    </span>
                    <?php ActiveForm::begin(['action' => ['/site/logout'], 'method' => 'post', 'options' => ['class' => 'm-0']]); ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= Yii::t('app', 'Logout') ?></button>
                    <?php ActiveForm::end(); ?>
                <?php endif; ?>
            </div>
        </header>

        <div class="sr-page flex-grow-1">
            <div class="sr-page-header">
                <div>
                    <h1 class="sr-page-title"><?= Html::encode($pageTitle) ?></h1>
                    <p class="sr-page-subtitle"><?= Html::encode($pageSubtitle) ?></p>
                </div>
                <?php if (!$isGuest): ?>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newOrderModal">
                        <i class="bi bi-plus-lg"></i><span>New order</span>
                    </button>
                </div>
                <?php endif; ?>
            </div>
            <div class="sr-content-wrap">
                <?= $content ?>
            </div>
        </div>
    </main>
</div>

<div class="modal fade" id="newOrderModal" tabindex="-1" aria-labelledby="newOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content" style="border-radius:var(--radius-lg);border:1px solid var(--border-subtle);">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="newOrderModalLabel">Create new order</h5>
                    <p class="text-body-secondary small mb-0">Dispatch to the nearest available Phnom Penh driver.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php $form = ActiveForm::begin([
                'id' => $newOrderFormId,
                'action' => $newOrderFormUrl,
                'method' => 'post',
                'enableClientValidation' => false,
            ]); ?>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="<?= Html::encode($newOrderFormId) ?>-customer">Customer name</label>
                    <input id="<?= Html::encode($newOrderFormId) ?>-customer" name="OrderForm[customerName]" type="text" class="form-control" placeholder="e.g. Sopheak Chan" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="<?= Html::encode($newOrderFormId) ?>-phone">Phone number</label>
                    <input id="<?= Html::encode($newOrderFormId) ?>-phone" name="OrderForm[phone]" type="tel" class="form-control" placeholder="+855 12 345 678" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="<?= Html::encode($newOrderFormId) ?>-pickup">Pickup address</label>
                    <input id="<?= Html::encode($newOrderFormId) ?>-pickup" name="OrderForm[pickup]" type="text" class="form-control" placeholder="Warehouse or pickup point" required>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="<?= Html::encode($newOrderFormId) ?>-dropoff">Drop-off address</label>
                    <input id="<?= Html::encode($newOrderFormId) ?>-dropoff" name="OrderForm[dropoff]" type="text" class="form-control" placeholder="Delivery destination" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create order</button>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
