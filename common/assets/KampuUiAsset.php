<?php

declare(strict_types=1);

namespace common\assets;

use yii\bootstrap5\BootstrapAsset;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\web\AssetBundle;

/**
 * KampuDelivery shared design system — single source of truth for UI tokens,
 * colors, spacing, typography and reusable component classes (.kd-*).
 *
 * Published once per tier (frontend / backend) from common/web, so customer,
 * driver and admin portals share the exact same styling without duplicating
 * token definitions.
 */
class KampuUiAsset extends AssetBundle
{
    public $sourcePath = '@common/web';
    public $css = [
        'css/kampu-ui.css',
    ];
    public $js = [];
    public $depends = [
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
    ];
}
