<?php

declare(strict_types=1);

/**
 * Shared bootstrap for all applications.
 *
 * All application timestamps are stored in UTC; display conversion is handled
 * by the formatter component using the business timezone.
 */
date_default_timezone_set('UTC');

$root = dirname(__DIR__, 2);

Yii::setAlias('@root', $root);
Yii::setAlias('@common', $root . '/common');
Yii::setAlias('@backend', $root . '/backend');
Yii::setAlias('@frontend', $root . '/frontend');
Yii::setAlias('@console', $root . '/console');
Yii::setAlias('@storage', $root . '/storage');
Yii::setAlias('@storageProofs', $root . '/storage/delivery-proofs');
