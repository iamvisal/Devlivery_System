<?php

declare(strict_types=1);

namespace frontend\assets;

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
    ];
    public $js = [];
    public $depends = [
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
    ];
}
