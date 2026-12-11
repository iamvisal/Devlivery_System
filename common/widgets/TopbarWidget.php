<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * TopbarWidget — shared 64px sticky topbar used by customer, driver and
 * admin portals.
 *
 * Branding, EN/KM language switcher, USD/KHR currency toggle and the user
 * profile pill + logout are rendered identically everywhere; only the
 * portal name / brand / JS object differ via properties.
 *
 * @property string  $portal          'customer' | 'driver' | 'admin'
 * @property string  $brand           Brand name (defaults per portal)
 * @property bool    $showSidebarToggle  Show mobile sidebar toggle button
 * @property string  $sidebarTarget   Offcanvas target id for mobile toggle
 * @property string  $jsObject        Global JS object name (defaults per portal)
 */
class TopbarWidget extends BaseWidget
{
    public string $portal = 'customer';
    public ?string $brand = null;
    public bool $showSidebarToggle = false;
    public ?string $sidebarTarget = null;
    public ?string $jsObject = null;

    public function run(): string
    {
        $isGuest = Yii::$app->user->isGuest;
        $jsObject = $this->jsObject ?? ($this->portal === 'admin' ? 'kampuAdmin' : 'kampu');
        $brand = $this->brand ?? Yii::t('app', 'visal Delivery');
        // Each tier's CSS themes .kd-topbar (light for customer/driver,
        // dark for admin) — keep the class identical everywhere.
        $topbarClass = 'kd-topbar px-3 py-2';

        return $this->renderWidgetView('default', [
            'portal' => $this->portal,
            'brand' => $brand,
            'jsObject' => $jsObject,
            'isGuest' => $isGuest,
            'topbarClass' => $topbarClass,
            'showSidebarToggle' => $this->showSidebarToggle,
            'sidebarTarget' => $this->sidebarTarget,
            'menuBtnId' => $this->portal === 'admin' ? 'adminMenuBtn' : null,
        ]);
    }
}
