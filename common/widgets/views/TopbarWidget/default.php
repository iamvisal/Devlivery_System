<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var string       $portal
 * @var string       $brand
 * @var string       $jsObject
 * @var bool         $isGuest
 * @var string       $topbarClass
 * @var bool         $showSidebarToggle
 * @var string|null  $sidebarTarget
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

?>
<header class="<?= Html::encode($topbarClass) ?> sr-public-nav" style="padding:0;">
    <div class="container-fluid px-3 px-lg-4" style="max-width:1400px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <?php if ($showSidebarToggle && $sidebarTarget): ?>
                    <button type="button"
                        <?= !empty($menuBtnId) ? 'id="' . Html::encode($menuBtnId) . '" ' : '' ?>
                        class="btn btn-outline-secondary btn-sm d-lg-none px-2 py-1"
                        data-bs-toggle="offcanvas" data-bs-target="<?= Html::encode($sidebarTarget) ?>"
                        aria-label="<?= Yii::t('app', 'Open menu') ?>">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                <?php endif; ?>

                <a href="<?= $portal === 'admin' ? Url::to(['/site/index']) : Url::to(['/site/index']) ?>"
                   class="d-flex align-items-center gap-2 text-decoration-none">
                    <span class="sr-brand-mark">SR</span>
                    <span class="fw-bold" style="font-size:1rem;color:var(--text-primary);">
                        <?= Html::encode($brand) ?>
                    </span>
                </a>
            </div>

            <div class="d-flex align-items-center gap-2 ms-auto">
                <button type="button" class="sr-theme-btn" onclick="(function(){var h=document.documentElement,b=document.body,n=(h.getAttribute('data-theme')==='light'?'dark':'light');h.setAttribute('data-theme',n);b.setAttribute('data-theme',n);localStorage.setItem('sr-theme',n);var l=this.querySelector('.sr-theme-label');if(l)l.textContent=n==='light'?'Dark':'Light';}).call(this)" aria-label="Toggle theme">
                    <i class="bi bi-circle-half"></i> <span class="sr-theme-label">Theme</span>
                </button>
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Language toggle') ?>">
                    <button type="button" class="kd-toggle-btn active font-mono" id="langEnBtn" onclick="<?= Html::encode($jsObject) ?>.setLanguage('en')">EN</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="langKmBtn" onclick="<?= Html::encode($jsObject) ?>.setLanguage('km')">ខ្មែរ</button>
                </div>
                <div class="kd-toggle-group" role="group" aria-label="<?= Yii::t('app', 'Currency toggle') ?>">
                    <button type="button" class="kd-toggle-btn active font-mono" id="curUsdBtn" onclick="<?= Html::encode($jsObject) ?>.setCurrency('USD')">USD $</button>
                    <button type="button" class="kd-toggle-btn font-mono" id="curKhrBtn" onclick="<?= Html::encode($jsObject) ?>.setCurrency('KHR')">KHR ៛</button>
                </div>

                <div class="kd-user-pill" id="topbarUserPill">
                    <div class="d-none d-md-flex align-items-center gap-2">
                        <i class="bi bi-person-circle" style="color:var(--text-secondary);"></i>
                        <span class="fw-semibold" style="font-size:0.82rem;color:var(--text-primary);" id="topbarUserName">
                            <?= !$isGuest ? Html::encode((string) (Yii::$app->user->identity->username ?? 'Guest'))
                                : ($portal === 'admin' ? Yii::t('app', 'Admin') : Yii::t('app', 'Guest Visitor')) ?>
                        </span>
                        <span class="kd-role-badge" id="topbarUserRole">
                            <?= !$isGuest ? Yii::t('app', $portal === 'admin' ? 'Super Admin' : ($portal === 'driver' ? 'Driver' : 'Customer')) : Yii::t('app', 'Guest') ?>
                        </span>
                    </div>
                    <?php if ($isGuest): ?>
                        <a class="btn btn-sm btn-outline-secondary px-2 py-1 rounded-2 fw-semibold" style="font-size:0.78rem;"
                           href="<?= Url::to(['/site/login']) ?>" title="<?= Yii::t('app', 'Log in') ?>">
                            <i class="bi bi-box-arrow-in-right me-1 d-none d-sm-inline"></i>
                            <span class="d-none d-sm-inline"><?= Yii::t('app', 'Log in') ?></span>
                        </a>
                    <?php else: ?>
                        <?php ActiveForm::begin(['action' => Url::toRoute('site/logout'), 'method' => 'post', 'options' => ['class' => 'd-inline']]); ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger border-0 px-2 py-1 rounded-2 fw-semibold" style="font-size:0.78rem;" title="<?= Yii::t('app', 'Logout') ?>">
                            <i class="bi bi-box-arrow-right me-1 d-none d-sm-inline"></i>
                            <span class="d-none d-sm-inline"><?= Yii::t('app', 'Logout') ?></span>
                        </button>
                        <?php ActiveForm::end(); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</header>
