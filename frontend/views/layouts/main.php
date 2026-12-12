<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use common\widgets\Alert;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

$user = Yii::$app->user->identity;
$controller = Yii::$app->controller->id;
$isActive = static fn(string $ctrl): string => $controller === $ctrl ? 'active' : '';
$displayName = $user?->getDisplayName() ?? 'Driver';
$username = $user?->username ?? '';
$initial = mb_strtoupper(mb_substr($displayName !== '' ? $displayName : 'D', 0, 1));
$flashMessages = Yii::$app->session->getAllFlashes(true);
$hasActionBar = !empty($this->params['drvActionBar']);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>" data-bs-theme="light">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: 'Driver Portal') ?> | DeliveryMS Driver</title>
    <?php $this->head() ?>
</head>
<body class="drv-body">
<?php $this->beginBody() ?>
<div class="drv-app">
    <div class="drv-shell">
        <header class="drv-topbar">
            <div class="drv-topbar-start">
                <a class="drv-brand" href="<?= Url::to(['/site/index']) ?>" aria-label="DeliveryMS driver home">
                    <span class="drv-brand-mark"><i class="bi bi-truck" aria-hidden="true"></i></span>
                    <span>
                        <span class="drv-brand-name">DeliveryMS</span>
                        <span class="drv-brand-sub">Driver portal</span>
                    </span>
                </a>
            </div>
            <div class="drv-topbar-actions">
                <button class="drv-icon-btn" type="button" data-bs-toggle="modal" data-bs-target="#drvAccountSheet" aria-label="Open account">
                    <i class="bi bi-person" aria-hidden="true"></i>
                </button>
            </div>
        </header>

        <main class="drv-content<?= $hasActionBar ? ' drv-has-actionbar' : '' ?>">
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

        <nav class="drv-bottomnav" aria-label="Driver navigation">
            <a class="drv-navlink <?= $isActive('site') ?>" href="<?= Url::to(['/site/index']) ?>"<?= $controller === 'site' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-house-door<?= $isActive('site') ? '-fill' : '' ?>" aria-hidden="true"></i>
                <span>Home</span>
            </a>
            <a class="drv-navlink <?= $isActive('delivery') ?>" href="<?= Url::to(['/delivery/index']) ?>"<?= $controller === 'delivery' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-box-seam<?= $isActive('delivery') ? '-fill' : '' ?>" aria-hidden="true"></i>
                <span>Deliveries</span>
            </a>
            <button class="drv-navlink" id="gpsShareButton" type="button" data-gps-url="<?= Url::to(['/gps/submit']) ?>" aria-label="Share my current GPS location">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <span>Share GPS</span>
            </button>
            <button class="drv-navlink" type="button" data-bs-toggle="modal" data-bs-target="#drvAccountSheet" aria-label="Open account">
                <i class="bi bi-person" aria-hidden="true"></i>
                <span>Account</span>
            </button>
        </nav>
    </div>
</div>

<div class="modal fade drv-sheet" id="drvAccountSheet" tabindex="-1" aria-labelledby="drvAccountSheetLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="drv-sheet-handle" aria-hidden="true"></div>
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="drvAccountSheetLabel">Account</h2>
                    <p class="drv-sheet-sub">Signed in to the driver portal.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="drv-account-card">
                    <span class="drv-avatar" aria-hidden="true"><?= Html::encode($initial) ?></span>
                    <div class="min-w-0">
                        <div class="drv-account-name text-truncate"><?= Html::encode($displayName) ?></div>
                        <?php if ($username !== ''): ?>
                            <div class="drv-account-meta text-truncate"><?= Html::encode($username) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="drv-btn drv-btn-light" data-bs-dismiss="modal">Close</button>
                <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'm-0 flex-fill']) ?>
                <?= Html::submitButton('<i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out', [
                    'class' => 'drv-btn drv-btn-danger drv-btn-block',
                    'encode' => false,
                ]) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
