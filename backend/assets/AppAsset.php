<?php

declare(strict_types=1);

namespace backend\assets;

use common\assets\KampuUiAsset;
use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '/admin';
    public $css = [
        'css/kampudelivery-admin.css',
    ];
    public $js = [
        'js/kampudispatch-admin.js',
        'js/kampudelivery-admin.js',
    ];
    public $depends = [
        KampuUiAsset::class,
    ];
}
