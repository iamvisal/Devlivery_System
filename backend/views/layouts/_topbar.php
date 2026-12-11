<?php

declare(strict_types=1);

/**
 * Shared Topbar Component — used by both frontend (customer) and backend (admin) portals.
 *
 * @var yii\web\View $this
 * @var string       $portal   'customer' | 'admin' — controls which JS object (kampu / kampuAdmin) and brand name
 * @var string       $brand    Brand name to display
 * @var bool         $showSidebarToggle  Whether to show the mobile sidebar/offcanvas toggle button
 * @var string       $sidebarTarget     Offcanvas target ID (e.g. '#adminOffcanvas')
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$isGuest = Yii::$app->user->isGuest;
$jsObj   = $portal === 'admin' ? 'kampuAdmin' : 'kampu';
$brand   = $brand ?? ($portal === 'admin' ? Yii::t('app', 'KampuDelivery') : Yii::t('app', 'visal Delivery'));
$showSidebarToggle = $showSidebarToggle ?? false;
$sidebarTarget     = $sidebarTarget ?? null;
// Admin topbar is dark navy (#0F1C2E) -> white text; customer topbar is light -> dark text.
$topbarTextClass = $portal === 'admin' ? 'text-white' : 'text-dark';
?>
<!-- =========================================================================
     SHARED TOPOBAR (Customer + Admin Portal)
     Language / Currency + user profile pill + logout.
     ========================================================================= -->
<header class="kd-topbar px-3 py-2">
    <div class="container-fluid px-3 px-lg-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">

            <!-- Left: Sidebar toggle + Brand -->
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <?php if ($showSidebarToggle && $sidebarTarget): ?>
                    <button id="adminMenuBtn" class="btn kd-btn-outline btn-sm d-none d-lg-none px-2 py-1" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="<?= $sidebarTarget ?>"
                            aria-label="<?= Yii::t('app', 'Open menu') ?>">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                <?php endif; ?>

                <a href="<?= $portal === 'admin' ? '#' : \yii\helpers\Url::to(['/site/index']) ?>"
                   class="d-flex align-items-center gap-2 text-decoration-none <?= $topbarTextClass ?>"
                   <?= $portal === 'admin' ? 'onclick="return false;"' : '' ?>>
                    <span class="kd-brand-mark">
                        <i class="bi bi-box-seam-fill accent-dot"></i>
                    </span>
                    <span class="fw-bold tracking-tight d-none d-sm-inline" style="font-size: 1.02rem;">
                        <?= \yii\helpers\Html::encode($brand) ?>
                    </span>
                </a>

            </div>

            <!-- Right: Language, Currency, User Profile & Logout -->
            <div class="d-flex align-items-center gap-2 ms-auto">
                <!-- EN / Khmer Toggle -->
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Language toggle') ?>">
                    <button type="button" class="kd-toggle-btn active font-mono" id="langEnBtn" onclick="<?= $jsObj ?>.setLanguage('en')">EN</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="langKmBtn" onclick="<?= $jsObj ?>.setLanguage('km')">ខ្មែរ</button>
                </div>

                <!-- USD / KHR Toggle -->
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Currency toggle') ?>">
                    <button type="button" class="kd-toggle-btn active font-mono" id="curUsdBtn" onclick="<?= $jsObj ?>.setCurrency('USD')">USD $</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="curKhrBtn" onclick="<?= $jsObj ?>.setCurrency('KHR')">KHR ៛</button>
                </div>

                <!-- User Profile Pill & Logout -->
                <div class="kd-user-pill" id="topbarUserPill">
                    <div class="d-none d-md-flex align-items-center gap-2">
                        <i class="bi bi-person-circle text-secondary"></i>
                        <span class="fw-semibold <?= $topbarTextClass ?>" style="font-size:0.82rem;" id="topbarUserName">
                            <?= !$isGuest ? \yii\helpers\Html::encode((string) (Yii::$app->user->identity->username ?? 'Guest')) : ($portal === 'admin' ? 'Admin' : 'Guest Visitor') ?>
                        </span>
                        <span class="kd-role-badge" id="topbarUserRole">
                            <?= !$isGuest ? Yii::t('app', $portal === 'admin' ? 'Super Admin' : 'Customer') : Yii::t('app', 'Guest') ?>
                        </span>
                    </div>

                    <?php if ($isGuest): ?>
                        <a class="btn btn-sm btn-outline-secondary border-0 px-2 py-1 rounded-2 fw-semibold" style="font-size:0.78rem;"
                           href="<?= \yii\helpers\Url::to(['/site/login']) ?>" title="<?= Yii::t('app', 'Log in') ?>">
                            <i class="bi bi-box-arrow-in-right me-1 d-none d-sm-inline"></i>
                            <span class="d-none d-sm-inline ms-1" data-i18n="btn_logout"><?= Yii::t('app', 'Log in') ?></span>
                        </a>
                    <?php else: ?>
                        <?php ActiveForm::begin([
                            'action' => \yii\helpers\Url::toRoute('site/logout'),
                            'method' => 'post',
                            'options' => ['class' => 'd-inline'],
                        ]); ?>
                        <button type="submit"
                                class="btn btn-sm btn-outline-danger border-0 px-2 py-1 rounded-2 fw-semibold" style="font-size:0.78rem;"
                                title="<?= Yii::t('app', 'Logout') ?>">
                            <i class="bi bi-box-arrow-right me-1 d-none d-sm-inline"></i>
                            <span class="d-none d-sm-inline ms-1" data-i18n="btn_logout"><?= Yii::t('app', 'Logout') ?></span>
                        </button>
                        <?php ActiveForm::end(); ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</header>
