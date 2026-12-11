<?php

declare(strict_types=1);

namespace frontend\assets;

use common\assets\KampuUiAsset;
use yii\bootstrap5\BootstrapAsset;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    // Frontend web root is the site root on the single port.
    public $baseUrl = '';
    public $css = [
        'css/site.css',
        'css/kampudispatch-frontend.css',
        'css/kampudelivery-frontend.css',
        'css/swiftroute-ui.css',
    ];
    public $js = [
        'js/kampudispatch-shared.js',
        'js/kampudelivery-frontend.js',
    ];
    public $depends = [
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
        \common\assets\KampuUiAsset::class,
    ];
}
