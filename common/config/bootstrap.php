<?php

declare(strict_types=1);

/**
 * Registers path aliases for every tier. Loaded before any tier config.
 */
$root = dirname(__DIR__);

Yii::setAlias('@common', $root . '/common');
Yii::setAlias('@console', $root . '/console');
Yii::setAlias('@frontend', $root . '/frontend');
Yii::setAlias('@backend', $root . '/backend');
Yii::setAlias('@api', $root . '/api');
// Private file storage, outside every web root.
Yii::setAlias('@storage', $root . '/storage');
