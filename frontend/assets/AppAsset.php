<?php

declare(strict_types=1);

namespace frontend\assets;

use common\assets\KampuUiAsset;
use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '';
    public $css = [
        'css/kampudelivery-frontend.css',
    ];
    public $js = [
        'js/kampudispatch-shared.js',
        'js/kampudelivery-frontend.js',
    ];
    public $depends = [
        KampuUiAsset::class,
    ];
}
