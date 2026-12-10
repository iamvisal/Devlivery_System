<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryAttempt;
use common\models\DeliveryProof;
use common\models\Driver;
use common\services\DeliveryService;
use Yii;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * API v1 driver-scoped job flow (mobile apps / the driver tier).
 *
 * All actions require a bearer token whose user holds an active driver
 * profile, and every state change goes through the shared
 * [[DeliveryService]] — identical to the web tiers.
 *
 *   GET  /api/v1/driver/jobs?active=1
 *   POST /api/v1/driver/jobs/{id}/accept
 *   POST /api/v1/driver/jobs/{id}/status    {to: going_to_pickup|picked_up|in_transit|arrived}
 *   POST /api/v1/driver/jobs/{id}/attempt   {outcome, note?, latitude?, longitude?}
 *   POST /api/v1/driver/jobs/{id}/proof     (multipart: photo, signature)
 */
class DriverController extends Controller
{
    use BearerTokenAuth;

    private const STATUS_ALIASES = [
        'going_to_pickup' => Delivery::STATUS_GOING_TO_PICKUP,
        'picked_up' => Delivery::STATUS_PICKED_UP,
        'in_transit' => Delivery::STATUS_IN_TRANSIT,
        'arrived' => Delivery::STATUS_ARRIVED,
    ];

    /**
     * The driver's jobs; `?active=1` limits to open ones.
     */
    public function actionJobs(): Response
    {
        $driver = $this->requireDriver();

        $jobIds = DeliveryAssignment::find()
            ->select('delivery_id')
            ->where(['driver_id' => $driver->id])
            ->column();
        if ($jobIds === []) {
            return $this->asArray(['data' => []]);
        }

        $query = Delivery::find()->where(['in', 'id', $jobIds]);
        if (filter_var(Yii::$app->request->get('active', '0'), FILTER_VALIDATE_BOOLEAN)) {
            $query->andWhere(['in', 'status', Delivery::ACTIVE_STATUSES]);
        }

        $rows = [];
        foreach ($query->orderBy(['id' => SORT_DESC])->limit(50)->all() as $d) {
            $rows[] = [
                'id' => (int) $d->id,
                'delivery_code' => $d->delivery_code,
                'status' => (int) $d->status,
                'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
                'order_number' => $d->order?->order_number,
                'customer' => $d->order?->customer?->name,
                'fee' => (float) $d->fee,
                'currency' => $d->currency,
            ];
        }

        return $this->asArray(['data' => $rows]);
    }

    /**
     * Accept the job: assigned -> accepted.
     */
    public function actionAccept(int $id): Response
    {
        $driver = $this->requireDriver();
        $this->ensureJobForDriver($id, $driver);

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->acceptJob($id, (int) $driver->id));

        return $this->asArray(['data' => $this->job($id)]);
    }

    /**
     * Post an in-field status (going_to_pickup / picked_up / in_transit /
     * arrived).
     */
    public function actionStatus(int $id): Response
    {
        $driver = $this->requireDriver();
        $this->ensureJobForDriver($id, $driver);

        $toAlias = (string) (Yii::$app->request->post()['to'] ?? '');
        if (!isset(self::STATUS_ALIASES[$toAlias])) {
            throw new BadRequestHttpException('Unknown status "' . $toAlias . '". Use one of: ' . implode(', ', array_keys(self::STATUS_ALIASES)) . '.');
        }
        $to = self::STATUS_ALIASES[$toAlias];

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->driverTransition($id, (int) $driver->id, $to));

        return $this->asArray(['data' => $this->job($id)]);
    }

    /**
     * Record an attempt. Success delivers; failure flips to failed.
     */
    public function actionAttempt(int $id): Response
    {
        $driver = $this->requireDriver();
        $this->ensureJobForDriver($id, $driver);

        $body = Yii::$app->request->post();
        $outcome = (int) ($body['outcome'] ?? 0);
        if (!isset(DeliveryAttempt::OUTCOME_MAP[$outcome])) {
            throw new BadRequestHttpException('Unknown outcome. Use one of: ' . implode(', ', array_keys(DeliveryAttempt::OUTCOME_MAP)) . '.');
        }

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->recordAttempt(
            $id,
            (int) $driver->id,
            $outcome,
            $body['note'] ?: null,
            isset($body['latitude']) && $body['latitude'] !== '' ? (float) $body['latitude'] : null,
            isset($body['longitude']) && $body['longitude'] !== '' ? (float) $body['longitude'] : null
        ));

        return $this->asArray(['data' => $this->job($id)]);
    }

    /**
     * Capture PoD (multipart: `photo` required, `signature` optional,
     * `proof[latitude]` / `proof[longitude]` optional).
     */
    public function actionProof(int $id): Response
    {
        $driver = $this->requireDriver();
        $this->ensureJobForDriver($id, $driver);

        $photo = $this->uploadedFile('photo');
        if ($photo === null) {
            throw new BadRequestHttpException('Multipart field "photo" (delivery image) is required.');
        }
        $signature = $this->uploadedFile('signature');

        $post = Yii::$app->request->post('proof', []);

        $proof = $this->callServiceReturning(fn () => Yii::createObject(DeliveryService::class)->captureProof(
            $id,
            (int) $driver->id,
            $photo,
            $signature,
            isset($post['latitude']) && $post['latitude'] !== '' ? (float) $post['latitude'] : null,
            isset($post['longitude']) && $post['longitude'] !== '' ? (float) $post['longitude'] : null
        ));

        return $this->asArray([
            'data' => $this->job($id),
            'proof' => [
                'id' => (int) $proof->id,
                'photo_path' => $proof->photo_path,
                'signature_path' => $proof->signature_path,
            ],
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * The driver must have worked on this delivery (any assignment row).
     */
    private function ensureJobForDriver(int $id, Driver $driver): void
    {
        $owns = DeliveryAssignment::find()
            ->where(['delivery_id' => $id, 'driver_id' => $driver->id])
            ->one();
        if ($owns === null) {
            throw new BadRequestHttpException('This delivery is not (or was never) assigned to you.');
        }
    }

    private function callServiceReturning(callable $fn): DeliveryProof
    {
        try {
            return $fn();
        } catch (\yii\base\InvalidCallException | \yii\base\NotSupportedException $e) {
            throw new \yii\web\ConflictHttpException($e->getMessage(), 409, $e);
        }
    }

    private function job(int $id): ?array
    {
        $d = Delivery::find()->where(['id' => $id])->one();
        if ($d === null) {
            return null;
        }

        return [
            'id' => (int) $d->id,
            'delivery_code' => $d->delivery_code,
            'status' => (int) $d->status,
            'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
            'order_number' => $d->order?->order_number,
            'customer' => $d->order?->customer?->name,
            'fee' => (float) $d->fee,
            'delivered_at' => $d->delivered_at,
        ];
    }
}
