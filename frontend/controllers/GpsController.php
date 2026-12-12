<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\services\DriverLocationService;
use Yii;
use yii\web\Response;

class GpsController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['driver.access']],
        ];
    }

    /**
     * Accepts a single GPS sample from the driver's device (JSON or form POST).
     */
    public function actionSubmit(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            Yii::$app->response->statusCode = 405;
            return ['ok' => false, 'error' => 'POST required.'];
        }

        $driver = $this->currentDriver();
        $request = Yii::$app->request;

        $latitude = $request->post('latitude');
        $longitude = $request->post('longitude');

        if ($latitude === null || $longitude === null || !is_numeric($latitude) || !is_numeric($longitude)) {
            Yii::$app->response->statusCode = 422;
            return ['ok' => false, 'error' => 'Valid latitude and longitude are required.'];
        }

        try {
            $location = (new DriverLocationService())->record(
                $driver,
                (float) $latitude,
                (float) $longitude,
                $this->optionalFloat($request->post('accuracy')),
                $this->optionalFloat($request->post('speed')),
                $this->optionalFloat($request->post('heading')),
                $request->post('recorded_at') ? (string) $request->post('recorded_at') : null,
            );

            return [
                'ok' => true,
                'recorded_at' => $location->recorded_at,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
            ];
        } catch (\Throwable $e) {
            Yii::$app->response->statusCode = 422;
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function optionalFloat(mixed $value): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return (float) $value;
    }
}
