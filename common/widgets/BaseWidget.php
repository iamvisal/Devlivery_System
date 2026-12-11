<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\base\Widget;

/**
 * Base class for all KampuDelivery shared UI widgets.
 *
 * Provides a small helper to resolve a widget view template under
 * `common/widgets/views/<WidgetClassName>/<view>.php` and to wrap all
 * visible labels in `Yii::t('app', ...)`.
 */
abstract class BaseWidget extends Widget
{
    /**
     * Render a view template located at `common/widgets/views/<Class>/<view>.php`.
     *
     * @param string $view   view name (without .php), e.g. 'default'
     * @param array  $params variables to expose to the view
     * @return string rendered markup
     */
    public function renderWidgetView(string $view, array $params = []): string
    {
        $class = (new \ReflectionClass($this))->getShortName();
        $path = Yii::getAlias('@common/widgets/views/' . $class . '/' . $view . '.php');

        $viewObj = Yii::$app->getView();
        return $viewObj->renderFile($path, $params, $this);
    }

    /**
     * Translate a label inside every widget so EN / KM work site-wide.
     */
    protected function t(string $message, array $params = [], ?string $language = null): string
    {
        return Yii::t('app', $message, $params, $language);
    }
}
