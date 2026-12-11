<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\widgets\TopbarWidget;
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
$this->registerJs("try{if(window.lucide)lucide.createIcons();}catch(e){}(function(){var t=localStorage.getItem('sr-theme')||'light';document.documentElement.setAttribute('data-theme',t);document.body&&document.body.setAttribute('data-theme',t);var l=document.getElementById('sr-theme-label');if(l)l.textContent=t==='light'?'Dark Mode':'Light Mode';})();", \yii\web\View::POS_END);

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
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-theme="light">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?></title>
    <meta name="csrf-token" content="<?= Yii::$app->request->getCsrfToken() ?>">
</head>
<body class="kampu-admin-body" data-theme="light">
<?php $this->beginBody() ?>

<div class="sr-admin-shell">
    <aside class="sr-sidebar">
        <a class="sr-brand" href="<?= Url::to(['site/index']) ?>">
            <span class="sr-brand-mark">SR</span>
            <span>SwiftRoute</span>
        </a>
        <div class="sr-nav-group">
            <div class="sr-nav-label">Operations</div>
            <?php foreach ($adminSections as $key => $sec): ?>
                <?php $isActive = $sec['route'] && str_starts_with($sec['route'], $ctrlId . '/'); ?>
                <a class="sr-nav-item <?= $isActive ? 'active' : '' ?>" href="<?= $sec['route'] ? Url::to([$sec['route']]) : '#' ?>">
                    <i class="bi <?= Html::encode($sec['icon']) ?>"></i>
                    <span><?= Html::encode($sec['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <div style="margin-top:auto;padding-top:16px;border-top:1px solid var(--border-subtle);font-size:12px;color:var(--text-muted);">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><span class="sr-dot"></span><span>WebSocket Live</span></div>
            <div class="mono" style="font-size:11px;">localhost:8080/admin</div>
        </div>
    </aside>

    <main class="sr-main" id="main-content">
        <header class="sr-topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <div style="font-size:13px;color:var(--text-muted);" class="d-none d-md-block">Phnom Penh Dispatch / <span style="color:var(--text-secondary);font-weight:500;"><?= Html::encode($pageTitle) ?></span></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <button type="button" class="sr-theme-btn" id="sr-theme-toggle" onclick="(function(){var h=document.documentElement,b=document.body,n=(h.getAttribute('data-theme')==='light'?'dark':'light');h.setAttribute('data-theme',n);b.setAttribute('data-theme',n);localStorage.setItem('sr-theme',n);var l=document.getElementById('sr-theme-label');if(l)l.textContent=n==='light'?'Dark Mode':'Light Mode';})();">
                    <i class="bi bi-circle-half"></i> <span id="sr-theme-label">Dark Mode</span>
                </button>
                <span class="badge" style="background:var(--primary-50);color:var(--primary-700);">Super Admin</span>
                <?php if (!Yii::$app->user->isGuest): ?>
                    <span style="font-size:13px;color:var(--text-secondary);" class="d-none d-md-inline"><?= Html::encode($user->username ?? 'Admin') ?></span>
                    <?php $logoutForm = ActiveForm::begin(['action' => ['/site/logout'], 'method' => 'post', 'options' => ['class' => 'm-0']]); ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button>
                    <?php ActiveForm::end(); ?>
                <?php endif; ?>
            </div>
        </header>

        <div class="sr-page">
            <div class="sr-page-header">
                <div>
                    <h1 class="sr-page-title"><?= Html::encode($pageTitle) ?></h1>
                    <p class="sr-page-subtitle"><?= Html::encode($pageSubtitle) ?></p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newOrderModal">
                        <i class="bi bi-plus-lg"></i><span>New order</span>
                    </button>
                </div>
            </div>
            <?= $content ?>
        </div>
    </main>
</div>

<!-- New Order Modal (SwiftRoute shell, keeps Yii form + CSRF) -->
<div class="modal fade" id="newOrderModal" tabindex="-1" aria-labelledby="newOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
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
