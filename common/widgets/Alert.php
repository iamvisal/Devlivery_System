<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\bootstrap5\Alert as BootstrapAlert;
use yii\bootstrap5\Widget;

/**
 * Renders session flash messages as Bootstrap 5 alerts.
 */
class Alert extends Widget
{
    public array $alertTypes = [
        'error' => 'danger',
        'danger' => 'danger',
        'success' => 'success',
        'info' => 'info',
        'warning' => 'warning',
        'primary' => 'primary',
        'secondary' => 'secondary',
    ];

    public function run(): string
    {
        $session = Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        $html = '';
        foreach ($this->alertTypes as $type => $class) {
            $flashes = $session->getFlash($type, []);
            foreach ((array) $flashes as $flash) {
                $html .= BootstrapAlert::widget([
                    'options' => ['class' => 'alert alert-' . $class . ' alert-dismissible fade show'],
                    'body' => $flash,
                    'closeButton' => ['label' => ''],
                ]);
            }
        }
        return $html;
    }
}
