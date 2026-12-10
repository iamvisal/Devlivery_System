<?php

declare(strict_types=1);

namespace api\controllers\v1;

use Yii;
use yii\db\Connection;
use yii\rest\Controller;

/**
 * API v1 health probe: `GET /api/v1/health`.
 */
class HealthController extends Controller
{
    /**
     * Reports API tier status and DB connectivity.
     */
    public function actionIndex(): array
    {
        $db = [
            'connected' => false,
            'version' => null,
            'session_timezone' => null,
        ];
        try {
            /** @var Connection $connection */
            $connection = Yii::$app->get('db');
            $connection->open();
            $db['connected'] = true;
            $db['version'] = $connection->serverVersion;
            $db['session_timezone'] = $connection->createCommand("SELECT @@session.time_zone")->queryScalar();
        } catch (\Throwable) {
            // leave flags unset; the probe still reports the API tier is up
        }

        return [
            'status' => 'ok',
            'app' => Yii::$app->id,
            'env' => YII_ENV,
            'display_timezone' => Yii::$app->timeZone,
            'db' => $db,
        ];
    }
}
