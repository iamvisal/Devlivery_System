<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\enums\NotificationType;
use common\models\Notification;
use common\services\NotificationService;
use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);

$user = Yii::$app->user->identity;
$unread = 0;
$recentNotifications = [];
if ($user !== null) {
    try {
        $unread = (new NotificationService())->unreadCount((int) $user->id);
    } catch (\Throwable) {
        $unread = 0;
    }

    if (Yii::$app->user->can('notifications.view')) {
        try {
            $recentNotifications = Notification::find()
                ->andWhere(['user_id' => (int) $user->id])
                ->orderBy(['id' => SORT_DESC])
                ->limit(5)
                ->all();
        } catch (\Throwable) {
            $recentNotifications = [];
        }
    }
}

$controller = Yii::$app->controller->id;
$action = Yii::$app->controller->action->id;

$isActive = static function (string $ctrl, array $actions = []) use ($controller, $action): string {
    if ($controller !== $ctrl) {
        return '';
    }
    if ($actions !== [] && !in_array($action, $actions, true)) {
        return '';
    }
    return 'active';
};

$displayName = $user?->getDisplayName() ?? 'User';
$roleNames = $user?->getRoleNames() ?? [];
$roleLabel = $roleNames !== []
    ? implode(', ', array_map(
        static fn ($role): string => ucwords(str_replace(['_', '-'], ' ', (string) $role)),
        $roleNames,
    ))
    : 'Back-office staff';
$initials = mb_strtoupper(mb_substr($displayName, 0, 1));
$unreadLabel = $unread > 99 ? '99+' : (string) $unread;

$notificationIcon = static function (string $type): string {
    return match ($type) {
        NotificationType::ASSIGNMENT => 'bi-person-check',
        NotificationType::STATUS => 'bi-arrow-repeat',
        NotificationType::PAYMENT => 'bi-credit-card',
        default => 'bi-info-circle',
    };
};

$navGroups = [
    [
        'label' => 'Overview',
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'route' => ['/site/index'], 'permission' => 'dashboard.view', 'active' => $isActive('site', ['index'])],
        ],
    ],
    [
        'label' => 'Operations',
        'items' => [
            ['label' => 'Orders', 'icon' => 'bi-receipt', 'route' => ['/order/index'], 'permission' => 'orders.view', 'active' => $isActive('order')],
            ['label' => 'Deliveries', 'icon' => 'bi-box-seam', 'route' => ['/delivery/index'], 'permission' => 'deliveries.view', 'active' => $isActive('delivery', ['index', 'view', 'create', 'status'])],
            ['label' => 'Delivery Assignment', 'icon' => 'bi-person-check', 'route' => ['/delivery/assignments'], 'permission' => 'deliveries.assign', 'active' => $isActive('delivery', ['assignments', 'assign'])],
            ['label' => 'Customers', 'icon' => 'bi-people', 'route' => ['/customer/index'], 'permission' => 'customers.view', 'active' => $isActive('customer')],
        ],
    ],
    [
        'label' => 'Fleet',
        'items' => [
            ['label' => 'Drivers', 'icon' => 'bi-person-badge', 'route' => ['/driver/index'], 'permission' => 'drivers.view', 'active' => $isActive('driver')],
            ['label' => 'Vehicles', 'icon' => 'bi-truck-front', 'route' => ['/vehicle/index'], 'permission' => 'vehicles.view', 'active' => $isActive('vehicle')],
            ['label' => 'Driver-Vehicle Assignment', 'icon' => 'bi-link-45deg', 'route' => ['/fleet-assignment/index'], 'permission' => 'fleet.view', 'active' => $isActive('fleet-assignment')],
        ],
    ],
    [
        'label' => 'Finance',
        'items' => [
            ['label' => 'Payments', 'icon' => 'bi-cash-coin', 'route' => ['/payment/index'], 'permission' => 'payments.view', 'active' => $isActive('payment')],
            ['label' => 'Reports', 'icon' => 'bi-bar-chart', 'route' => ['/report/index'], 'permission' => 'reports.view', 'active' => $isActive('report')],
        ],
    ],
    [
        'label' => 'Tracking',
        'items' => [
            ['label' => 'GPS Location Map', 'icon' => 'bi-geo-alt', 'route' => ['/gps/index'], 'permission' => 'gps.view', 'active' => $isActive('gps')],
            ['label' => 'Notification Center', 'icon' => 'bi-bell', 'route' => ['/notification/index'], 'permission' => 'notifications.view', 'active' => $isActive('notification'), 'badge' => $unread],
        ],
    ],
    [
        'label' => 'Administration',
        'items' => [
            ['label' => 'User Management', 'icon' => 'bi-person-gear', 'route' => ['/user/index'], 'permission' => 'users.view', 'active' => $isActive('user')],
            ['label' => 'Roles & Permissions', 'icon' => 'bi-shield-lock', 'route' => ['/role/index'], 'permission' => 'roles.view', 'active' => $isActive('role')],
            ['label' => 'Audit Logs', 'icon' => 'bi-journal-text', 'route' => ['/audit-log/index'], 'permission' => 'audit.view', 'active' => $isActive('audit-log')],
        ],
    ],
];

$quickAction = null;

?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>" data-bs-theme="light">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <script>
        try {
            if (window.localStorage.getItem('dms.sidebar') === 'collapsed') {
                document.documentElement.classList.add('dms-sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: 'Delivery Management') ?> | DeliveryMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php $this->head() ?>
</head>
<body class="dms-body">
<?php $this->beginBody() ?>
<div class="dms-shell">
    <aside class="dms-sidebar" id="dmsSidebar" aria-label="Main navigation">
        <div class="dms-sidebar-top">
            <a class="dms-brand" href="<?= Url::to(['/site/index']) ?>">
                <span class="dms-brand-mark"><i class="bi bi-truck"></i></span>
                <span class="dms-brand-text">
                    <span class="dms-brand-name">DeliveryMS</span>
                    <span class="dms-brand-sub">Logistics console</span>
                </span>
            </a>
            <button class="dms-sidebar-close d-lg-none" id="dmsSidebarClose" type="button" aria-label="Close navigation">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="dms-nav">
            <?php foreach ($navGroups as $group): ?>
                <?php
                $visibleItems = array_filter(
                    $group['items'],
                    static fn (array $item): bool => Yii::$app->user->can($item['permission']),
                );
                ?>
                <?php if ($visibleItems !== []): ?>
                    <div class="nav-section"><?= Html::encode($group['label']) ?></div>
                    <?php foreach ($visibleItems as $item): ?>
                        <a class="nav-link <?= $item['active'] ?>"
                           href="<?= Url::to($item['route']) ?>"
                           title="<?= Html::encode($item['label']) ?>"
                           <?= $item['active'] !== '' ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= Html::encode($item['icon']) ?>" aria-hidden="true"></i>
                            <span class="nav-label"><?= Html::encode($item['label']) ?></span>
                            <?php if (!empty($item['badge'])): ?>
                                <span class="nav-count"><?= $item['badge'] > 99 ? '99+' : (int) $item['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="dms-sidebar-footer">
            <?php if (Yii::$app->user->can('profile.manage')): ?>
                <a class="dms-sidebar-user" href="<?= Url::to(['/profile/index']) ?>" title="<?= Html::encode($displayName) ?>">
            <?php else: ?>
                <div class="dms-sidebar-user">
            <?php endif; ?>
                <span class="dms-avatar"><?= Html::encode($initials) ?></span>
                <span class="dms-sidebar-user-text">
                    <span class="dms-user-name"><?= Html::encode($displayName) ?></span>
                    <span class="dms-user-role"><?= Html::encode($roleLabel) ?></span>
                </span>
                <span class="dms-status-dot" title="Signed in"></span>
            <?php if (Yii::$app->user->can('profile.manage')): ?>
                </a>
            <?php else: ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <div class="dms-sidebar-backdrop" id="dmsSidebarBackdrop" aria-hidden="true"></div>

    <div class="dms-main">
        <header class="dms-topbar">
            <div class="dms-topbar-start">
                <button class="dms-icon-btn d-none d-lg-inline-flex" id="dmsSidebarCollapse" type="button"
                        aria-controls="dmsSidebar" aria-expanded="true" aria-label="Toggle sidebar">
                    <i class="bi bi-layout-sidebar-inset dms-collapse-icon-expanded" aria-hidden="true"></i>
                    <i class="bi bi-layout-sidebar dms-collapse-icon-collapsed" aria-hidden="true"></i>
                </button>
                <button class="dms-icon-btn d-lg-none" id="dmsSidebarToggle" type="button"
                        aria-controls="dmsSidebar" aria-expanded="false" aria-label="Open navigation">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <div class="dms-heading">
                    <h1 class="page-title"><?= Html::encode($this->title ?: 'Dashboard') ?></h1>
                    <?php if (!empty($this->params['breadcrumbs'])): ?>
                        <?= Breadcrumbs::widget([
                            'links' => $this->params['breadcrumbs'],
                            'options' => ['class' => 'breadcrumb'],
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dms-topbar-actions">
                <?php if ($quickAction !== null): ?>
                    <a class="dms-quick-action" href="<?= Url::to($quickAction['url']) ?>"
                       aria-label="<?= Html::encode($quickAction['label']) ?>" title="<?= Html::encode($quickAction['label']) ?>">
                        <i class="bi <?= Html::encode($quickAction['icon']) ?>" aria-hidden="true"></i>
                        <span><?= Html::encode($quickAction['label']) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (Yii::$app->user->can('notifications.view')): ?>
                    <div class="dropdown">
                        <button class="dms-icon-btn" type="button" data-bs-toggle="dropdown"
                                aria-expanded="false" aria-label="Notifications, <?= (int) $unread ?> unread">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <?php if ($unread > 0): ?>
                                <span class="dms-unread-badge"><?= $unreadLabel ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end dms-notification-menu">
                            <div class="dms-notif-head">
                                <span class="dms-notif-heading">Notifications</span>
                                <?php if ($unread > 0): ?>
                                    <span class="dms-notif-count"><?= (int) $unread ?> unread</span>
                                <?php endif; ?>
                            </div>
                            <div class="dms-notif-list">
                                <?php if ($recentNotifications === []): ?>
                                    <div class="dms-notif-empty">
                                        <i class="bi bi-bell-slash d-block mb-1"></i>
                                        You're all caught up.
                                    </div>
                                <?php endif; ?>
                                <?php foreach ($recentNotifications as $notification): ?>
                                    <?php /** @var Notification $notification */ ?>
                                    <a class="dms-notif-item" href="<?= Url::to(['/notification/index']) ?>">
                                        <span class="dms-notif-icon <?= $notification->isRead() ? '' : 'is-unread' ?>">
                                            <i class="bi <?= Html::encode($notificationIcon($notification->type)) ?>" aria-hidden="true"></i>
                                        </span>
                                        <span class="dms-notif-body">
                                            <span class="dms-notif-title"><?= Html::encode($notification->title) ?></span>
                                            <span class="dms-notif-time">
                                                <?= Html::encode(Yii::$app->formatter->asRelativeTime($notification->created_at)) ?>
                                            </span>
                                        </span>
                                        <?php if (!$notification->isRead()): ?>
                                            <span class="dms-notif-unread" aria-label="Unread"></span>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <div class="dms-notif-footer">
                                <a href="<?= Url::to(['/notification/index']) ?>">View all notifications <i class="bi bi-arrow-right-short"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="dms-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="dms-avatar"><?= Html::encode($initials) ?></span>
                        <span class="dms-user-text d-none d-sm-flex">
                            <span class="dms-user-name"><?= Html::encode($displayName) ?></span>
                            <span class="dms-user-role"><?= Html::encode($roleLabel) ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end dms-user-menu">
                        <li class="dms-user-menu-head">
                            <span class="dms-avatar"><?= Html::encode($initials) ?></span>
                            <span>
                                <span class="dms-user-name d-block"><?= Html::encode($displayName) ?></span>
                                <span class="dms-user-role d-block"><?= Html::encode($user?->email ?? '') ?></span>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if (Yii::$app->user->can('profile.manage')): ?>
                            <li>
                                <a class="dropdown-item" href="<?= Url::to(['/profile/index']) ?>">
                                    <i class="bi bi-person me-2"></i>Profile &amp; settings
                                </a>
                            </li>
                        <?php endif; ?>
                        <li>
                            <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'dms-signout-form']) ?>
                            <?= Html::submitButton('<i class="bi bi-box-arrow-right me-2"></i>Sign out', [
                                'class' => 'dropdown-item text-danger',
                                'encode' => false,
                            ]) ?>
                            <?= Html::endForm() ?>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="dms-content">
            <?= Alert::widget() ?>
            <?= $content ?>
        </main>

        <footer class="dms-footer d-flex flex-wrap gap-2 justify-content-between">
            <span>&copy; <?= date('Y') ?> Delivery Management System</span>
            <span>Times shown in <?= Html::encode(str_replace('_', ' ', (string) (Yii::$app->params['displayTimeZone'] ?? 'UTC'))) ?></span>
        </footer>
    </div>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
