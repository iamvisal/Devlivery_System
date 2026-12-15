<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryAttempt;
use common\models\DeliveryProof;
use common\models\DeliveryReturn;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\Order;
use common\models\OrderItem;
use common\models\Payment;
use common\services\DeliveryService;
use common\services\TrackingService;
use yii\db\Expression;
use Yii;
use yii\base\InvalidCallException;
use yii\base\NotSupportedException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Driver mobile web (Step 4) + browser GPS ingestion (Step 5).
 *
 * Mobile-first job flow for the driver's own deliveries: view assigned
 * jobs, accept, confirm pickup, update transit/arrival, record failed
 * attempts, and capture Proof of Delivery. All state changes run
 * through the shared [[DeliveryService]] state machine.
 *
 * `gps` accepts JSON fixes from the browser geolocation watcher embedded
 * in the driver views and stores them through [[TrackingService]]
 * (driver-scoped: a driver can only report its own location).
 */
class DriverController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['driver'],
                        'denyCallback' => function () { Yii::$app->session->setFlash('error', Yii::t('app', 'Please sign in with a driver account to access this page.')); return Yii::$app->response->redirect(['/site/login']); },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'accept' => ['post'],
                    'status' => ['post'],
                    'attempt' => ['post'],
                    'proof' => ['get','post'],
                    'proof-submit' => ['post'],
                    'return' => ['post'],
                    'gps' => ['post'],
                ],
            ],
        ];
    }

    /**
     * The driver's job board: active jobs + recently finished ones.
     *
     * Optimized: item count, order/customer and payment data are batched
     * into a handful of queries instead of one query per delivery row (N+1).
     */
    public function actionDashboard()
    {
        $driver = $this->requireDriver();

        $activeStatuses = [
            Delivery::STATUS_ASSIGNED,
            Delivery::STATUS_ACCEPTED,
            Delivery::STATUS_GOING_TO_PICKUP,
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ];

        $active = Delivery::find()
            ->alias('d')
            ->where(['in', 'd.status', $activeStatuses])
            ->leftJoin(
                'delivery_assignments da',
                'da.delivery_id = d.id AND da.status = :assignmentStatus',
                [':assignmentStatus' => DeliveryAssignment::STATUS_ACTIVE]
            )
            ->andWhere(['da.driver_id' => $driver->id])
            ->orderBy(['d.id' => SORT_ASC])
            ->all();

        // --- Batch load order-level data (avoids N+1 in the view) ---
        $orderIds = [];
        foreach ($active as $d) {
            $oid = (int) $d->order_id;
            if ($oid > 0 && !in_array($oid, $orderIds, true)) {
                $orderIds[] = $oid;
            }
        }

        // Item count per order_id: one GROUP BY query instead of one COUNT per delivery.
        $itemCounts = [];
        if ($orderIds !== []) {
            foreach (
                OrderItem::find()
                    ->select(['order_id', new Expression('COUNT(*) AS cnt')])
                    ->groupBy('order_id')
                    ->where(['in', 'order_id', $orderIds])
                    ->asArray()
                    ->all() as $row
            ) {
                $itemCounts[(int) $row['order_id']] = (int) $row['cnt'];
            }
        }

        // Orders + customers batched (with eager loading on the customer relation).
        $ordersById = [];
        if ($orderIds !== []) {
            foreach (Order::find()->where(['id' => $orderIds])->with('customer')->all() as $o) {
                $ordersById[(int) $o->id] = $o;
            }
        }

        // Payments per delivery_id: one query instead of one per delivery.
        $deliveryIds = array_map(fn ($d) => (int) $d->id, $active);
        $paymentsByDelivery = [];
        if ($deliveryIds !== []) {
            foreach (Payment::find()->where(['in', 'delivery_id', $deliveryIds])->indexBy('delivery_id')->all() as $p) {
                $paymentsByDelivery[(int) $p->delivery_id] = $p;
            }
        }

        $recent = Delivery::find()
            ->alias('d')
            ->where(['in', 'd.status', Delivery::TERMINAL_STATUSES])
            ->orderBy(['d.id' => SORT_DESC])
            ->limit(5)
            ->all();

        return $this->render('dashboard', [
            'driver' => $driver,
            'active' => $active,
            'recent' => $recent,
            'itemCounts' => $itemCounts,
            'ordersById' => $ordersById,
            'paymentsByDelivery' => $paymentsByDelivery,
        ]);
    }

    /**
     * A single job: details, next actions, attempts and proofs.
     */
    public function actionJob(int $id)
    {
        $driver = $this->requireDriver();
        $delivery = $this->findOwnedJob($id, $driver);

        $attempts = DeliveryAttempt::find()->where(['delivery_id' => $id])->orderBy(['id' => SORT_DESC])->all();
        $proof = DeliveryProof::find()->where(['delivery_id' => $id])->orderBy(['id' => SORT_DESC])->one();
        $history = DeliveryStatusHistory::find()->where(['delivery_id' => $id])->orderBy(['id' => SORT_DESC])->all();
        $items = OrderItem::find()->where(['order_id' => $delivery->order_id])->orderBy(['position' => SORT_ASC])->all();

        return $this->render('job', [
            'driver' => $driver,
            'delivery' => $delivery,
            'attempts' => $attempts,
            'proof' => $proof,
            'history' => $history,
            'items' => $items,
        ]);
    }

    /**
     * Accept the job: assigned -> accepted.
     */
    public function actionAccept(int $id)
    {
        $driver = $this->requireDriver();
        $this->runService(fn (DeliveryService $svc) => $svc->acceptJob($id, $driver->id), 'Job accepted.');

        return $this->redirect(['job', 'id' => $id]);
    }

    /**
     * Post a driver in-field transition (going_to_pickup / picked_up /
     * in_transit / arrived).
     */
    public function actionStatus(int $id, int $to)
    {
        $driver = $this->requireDriver();
        $note = match ($to) {
            Delivery::STATUS_GOING_TO_PICKUP => 'Heading to pickup',
            Delivery::STATUS_PICKED_UP => 'Picked up the order',
            Delivery::STATUS_IN_TRANSIT => 'In transit to customer',
            Delivery::STATUS_ARRIVED => 'Arrived at customer',
            default => null,
        };
        $this->runService(fn (DeliveryService $svc) => $svc->driverTransition($id, $driver->id, $to, $note), 'Status updated.');

        return $this->redirect(['job', 'id' => $id]);
    }

    /**
     * Record an attempt (success delivers; a failed attempt flips to
     * failed). Handles form render + submit.
     */
    public function actionAttempt(int $id)
    {
        $driver = $this->requireDriver();
        $delivery = $this->findOwnedJob($id, $driver);

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('DeliveryAttempt', []);
            $this->runService(
                fn (DeliveryService $svc) => $svc->recordAttempt(
                    $id,
                    $driver->id,
                    (int) ($post['outcome'] ?? 0),
                    $post['note'] ?: null,
                    isset($post['latitude']) && $post['latitude'] !== '' ? (float) $post['latitude'] : null,
                    isset($post['longitude']) && $post['longitude'] !== '' ? (float) $post['longitude'] : null
                ),
                'Attempt recorded.'
            );

            return $this->redirect(['job', 'id' => $id]);
        }

        return $this->render('attempt', [
            'driver' => $driver,
            'delivery' => $delivery,
            'attempt' => new DeliveryAttempt(),
        ]);
    }

    /**
     * Capture Proof of Delivery: photo (+ signature) with MIME/size
     * validation, stored under @storage outside the web root.
     */
    public function actionProof(int $id)
    {
        $driver = $this->requireDriver();
        $delivery = $this->findOwnedJob($id, $driver);

        if (Yii::$app->request->isPost) {
            $photo = \yii\web\UploadedFile::getInstanceByName('photo');
            $signature = \yii\web\UploadedFile::getInstanceByName('signature');
            $post = Yii::$app->request->post('proof', []);

            $photoFile = $photo instanceof \yii\web\UploadedFile ? $photo : null;
            if ($photoFile === null) {
                Yii::$app->session->setFlash('error', 'A delivery photo is required.');
                return $this->redirect(['proof', 'id' => $id]);
            }

            $this->runService(
                fn (DeliveryService $svc) => $svc->captureProof(
                    $id,
                    $driver->id,
                    $photoFile,
                    $signature instanceof \yii\web\UploadedFile ? $signature : null,
                    isset($post['latitude']) && $post['latitude'] !== '' ? (float) $post['latitude'] : null,
                    isset($post['longitude']) && $post['longitude'] !== '' ? (float) $post['longitude'] : null
                ),
                'Delivery completed Ã¢â‚¬â€ thank you!'
            );

            return $this->redirect(['job', 'id' => $id]);
        }

        return $this->render('proof', [
            'driver' => $driver,
            'delivery' => $delivery,
        ]);
    }

    /**
     * Mark the job returned to sender (from failed / arrived).
     */
    public function actionReturn(int $id)
    {
        $driver = $this->requireDriver();
        $post = Yii::$app->request->post('return', []);
        $this->runService(
            fn (DeliveryService $svc) => $svc->markReturned(
                $id,
                (int) $driver->user_id,
                (int) ($post['reason'] ?? 10),
                $post['reason_note'] ?: null,
                $post['returned_to'] ?: null
            ),
            'Delivery marked returned.'
        );

        return $this->redirect(['job', 'id' => $id]);
    }

    /**
     * AJAX Proof of Delivery submission from the driver dashboard POD
     * modal (canvas signature + optional photo). Validates CSRF and
     * runs through DeliveryService::captureProof().
     */
    public function actionProofSubmit(int $id)
    {
        $driver = $this->requireDriver();
        $delivery = $this->findOwnedJob($id, $driver);

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_JSON;

        $photo = UploadedFile::getInstanceByName('photo');
        $signatureData = Yii::$app->request->post('signature', null);
        $post = Yii::$app->request->post('proof', []);

        $latitude = isset($post['latitude']) && $post['latitude'] !== '' ? (float) $post['latitude'] : null;
        $longitude = isset($post['longitude']) && $post['longitude'] !== '' ? (float) $post['longitude'] : null;

        if ($photo === null || !$photo instanceof UploadedFile) {
            $response->statusCode = 400;
            return ['ok' => false, 'error' => 'A delivery photo is required.'];
        }

        // Convert base64 signature data URL to an UploadedFile if present.
        $signatureFile = null;
        if ($signatureData !== null && str_starts_with($signatureData, 'data:')) {
            $parts = explode(';', $signatureData, 2);
            $mime = str_replace('data:', '', $parts[0] ?? 'image/png');
            $base64 = explode(',', $signatureData, 2)[1] ?? '';
            $tempFile = tempnam(sys_get_temp_dir(), 'sig_') . '.png';
            if (file_put_contents($tempFile, base64_decode($base64)) !== false) {
                $signatureFile = new UploadedFile([
                    'tempName' => $tempFile,
                    'name' => 'signature.png',
                    'type' => $mime,
                    'size' => filesize($tempFile),
                    'error' => UPLOAD_ERR_OK,
                ]);
            }
        }

        try {
            Yii::createObject(DeliveryService::class)->captureProof(
                $id,
                $driver->id,
                $photo,
                $signatureFile,
                $latitude,
                $longitude
            );
            return ['ok' => true, 'message' => 'Delivery completed Ã¢â‚¬â€ POD captured.'];
        } catch (InvalidCallException | NotSupportedException $e) {
            $response->statusCode = 400;
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Stream a stored proof photo / signature (kept outside the web
     * root under @storage). Only the delivery's assigned driver can
     * fetch them.
     */
    public function actionProofFile(int $id, string $type = 'photo')
    {
        $driver = $this->requireDriver();
        $proof = DeliveryProof::find()->where(['id' => $id])->one();
        if ($proof === null) {
            throw new NotFoundHttpException('Proof not found.');
        }

        $relPath = $type === 'signature' ? $proof->signature_path : $proof->photo_path;
        if ($relPath === null) {
            throw new NotFoundHttpException('No ' . $type . ' was captured for this proof.');
        }

        // The proof must belong to a delivery this driver worked.
        $owns = DeliveryAssignment::find()
            ->where(['delivery_id' => $proof->delivery_id, 'driver_id' => $driver->id])
            ->one();
        if ($owns === null) {
            throw new NotFoundHttpException('Proof not found.');
        }

        // Serve only a file whose name matches the stored relative path.
        $safeName = basename($relPath);
        $absolute = Yii::getAlias('@storage') . '/' . str_replace('/', DIRECTORY_SEPARATOR, dirname($relPath)) . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($absolute) || !hash_equals(basename($absolute), $safeName)) {
            throw new NotFoundHttpException('Proof file missing.');
        }

        $mime = match (strtolower(pathinfo($safeName, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        Yii::$app->response->contentType = $mime;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        Yii::$app->response->content = file_get_contents($absolute);

        return Yii::$app->response;
    }

    /**
     * Browser GPS ingestion (Step 5). The driver web tier posts JSON fixes
     * (from the geolocation watcher embedded in the dashboard/job views).
     * Session-scoped: only the logged-in driver's own location is stored.
     *
     * Returns a small JSON envelope so the embedded watcher can tell
     * "sent" from "re-queued".
     */
    public function actionGps(): Response
    {
        $driver = $this->requireDriver();

        $raw = file_get_contents('php://input');
        $data = json_decode($raw === false ? '' : $raw, true);
        if (!is_array($data)) {
            $data = (array) Yii::$app->request->postParams;
        }

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_JSON;

        try {
            $location = Yii::createObject(TrackingService::class)->reportLocation($driver, $data);
            $response->data = [
                'ok' => true,
                'location_id' => (int) $location->id,
                'received_at' => (string) $location->received_at,
            ];
        } catch (InvalidCallException $e) {
            $response->statusCode = 400;
            $response->data = ['ok' => false, 'error' => $e->getMessage()];
        }

        return $response;
    }

    // ------------------------------------------------------------------

    /**
     * The logged-in user's active driver profile, or a 404.
     */
    private function requireDriver(): Driver
    {
        $driver = Driver::find()->where([
            'user_id' => Yii::$app->user->id,
            'status' => Driver::STATUS_ACTIVE,
        ])->one();

        if ($driver === null) {
            throw new NotFoundHttpException('This account has no active driver profile.');
        }

        return $driver;
    }

    /**
     * Find a delivery the driver is (or was) on; 404 otherwise.
     */
    private function findOwnedJob(int $id, Driver $driver): Delivery
    {
        $delivery = Delivery::find()->where(['id' => $id])->one();
        if ($delivery === null) {
            throw new NotFoundHttpException('The requested delivery does not exist.');
        }

        $isOn = DeliveryAssignment::find()
            ->where(['delivery_id' => $id, 'driver_id' => $driver->id])
            ->one();
        if ($isOn === null) {
            throw new NotFoundHttpException('You are not assigned to this delivery.');
        }

        return $delivery;
    }

    /**
     * Run a service call with driver-facing flash handling.
     */
    private function runService(callable $fn, string $successFlash): void
    {
        try {
            $fn(\Yii::createObject(DeliveryService::class));
            Yii::$app->session->setFlash('success', $successFlash);
        } catch (InvalidCallException | NotSupportedException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }
    }
}


