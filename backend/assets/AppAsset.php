<?php

declare(strict_types=1);

namespace backend\assets;

use common\assets\KampuUiAsset;
use yii\bootstrap5\BootstrapAsset;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    // Single-port: the backend web root is served under /admin.
    public $baseUrl = '/admin';
    public $css = [
        'css/site.css',
        'css/kampudispatch-admin.css',
        'css/kampudelivery-admin.css',
        'css/swiftroute-ui.css',
    ];
    public $js = [
        'js/kampudispatch-admin.js',
        'js/kampudelivery-admin.js',
    ];
    public $depends = [
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
        \common\assets\KampuUiAsset::class,
    ];
}
