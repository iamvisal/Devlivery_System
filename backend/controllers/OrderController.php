<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Customer;
use common\models\Delivery;
use common\models\DeliveryZone;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\models\OrderStatusHistory;
use common\models\User;
use common\services\OrderService;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Order management for the admin tier.
 *
 * Create orders with pickup/delivery address snapshots, line items, status
 * history logging, and automatic Delivery creation on confirmation.
 */
class OrderController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['manageOrders'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'confirm' => ['post'],
                    'status' => ['post'],
                    'bulk-delete' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all orders.
     */
    public function actionIndex()
    {
        $query = Order::find()->with(['customer', 'delivery', 'statusHistory.changedBy']);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single order with addresses, items and status history.
     */
    public function actionView(int $id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new order.
     *
     * The form submits pickup/delivery addresses and line items. On submit,
     * the order is created in PENDING status. A separate "Confirm" action
     * moves it to CONFIRMED and creates the ready-for-dispatch Delivery.
     */
    public function actionCreate()
    {
        $customers = Customer::find()
            ->andWhere(['status' => Customer::STATUS_ACTIVE])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $model = new Order();
        $orderAddress = new OrderAddress();
        $orderItem = new OrderItem();

        $request = Yii::$app->request;
        $post = $request->post();

        if ($model->load($post) && $request->isPost) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $model->customer_id = (int) $post['Order']['customer_id'];
                $model->currency = $post['Order']['currency'] ?? 'USD';
                $model->status = Order::STATUS_PENDING;
                $model->created_by = Yii::$app->user->id;
                $model->subtotal = (float) ($post['Order']['subtotal'] ?? 0);
                $model->delivery_fee = (float) ($post['Order']['delivery_fee'] ?? 0);
                $model->discount_amount = (float) ($post['Order']['discount_amount'] ?? 0);
                $model->total_amount = (float) ($post['Order']['total_amount'] ?? 0);
                $model->payment_responsibility = $post['Order']['payment_responsibility'] ?? Order::PAYMENT_RESPONSIBILITY_SENDER;
                $model->notes = $post['Order']['notes'] ?? null;
                $model->order_number = $this->generateOrderNumber();
                $model->tracking_number = $this->generateTrackingNumber();

                if (!$model->save(false)) {
                    throw new \Exception('Order save failed: ' . json_encode($model->getErrors()));
                }

                // Addresses
                $addresses = $post['OrderAddress'] ?? [];
                foreach ($addresses as $idx => $addr) {
                    $address = new OrderAddress();
                    $address->setAttributes($addr, false);
                    $address->order_id = $model->id;
                    $address->address_type = $addr['address_type'] ?? OrderAddress::TYPE_PICKUP;
                    if (!$address->save(false)) {
                        throw new \Exception('Address save failed: ' . json_encode($address->getErrors()));
                    }
                }

                // Items
                $items = $post['OrderItem'] ?? [];
                $position = 1;
                foreach ($items as $item) {
                    $orderItem = new OrderItem();
                    $orderItem->setAttributes($item, false);
                    $orderItem->order_id = $model->id;
                    $orderItem->position = $position++;
                    if (!$orderItem->save(false)) {
                        throw new \Exception('Item save failed: ' . json_encode($orderItem->getErrors()));
                    }
                }

                // Status history
                $history = new OrderStatusHistory();
                $history->order_id = $model->id;
                $history->old_status = null;
                $history->new_status = Order::STATUS_PENDING;
                $history->changed_by = Yii::$app->user->id;
                $history->note = 'Order created';
                $history->changed_at = gmdate('Y-m-d H:i:s');
                $history->save(false);

                $transaction->commit();

                Yii::$app->session->setFlash('success', 'Order created (pending).');
                return $this->redirect(['view', 'id' => $model->id]);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', $e->getMessage());
            }
        }

        return $this->render('create', [
            'model' => $model,
            'orderAddress' => $orderAddress,
            'orderItem' => $orderItem,
            'customers' => $customers,
        ]);
    }

    /**
     * Confirm an order: move to CONFIRMED and create a ready-for-dispatch
     * Delivery record inside a transaction.
     */
    public function actionConfirm(int $id)
    {
        $order = $this->findModel($id);

        if ($order->status !== Order::STATUS_PENDING) {
            Yii::$app->session->setFlash('error', 'Only pending orders can be confirmed.');
            return $this->redirect(['view', 'id' => $order->id]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $order->status = Order::STATUS_CONFIRMED;
            if (!$order->save(false)) {
                throw new \Exception('Order confirm failed: ' . json_encode($order->getErrors()));
            }

            $this->logOrderStatus($order->id, Order::STATUS_PENDING, Order::STATUS_CONFIRMED, (int) Yii::$app->user->id, 'Order confirmed');

            $delivery = new Delivery();
            $delivery->order_id = $order->id;
            $delivery->delivery_code = $this->generateDeliveryCode();
            $delivery->status = Delivery::STATUS_PENDING;
            $delivery->fee = $order->delivery_fee;
            $delivery->currency = $order->currency;
            $delivery->notes = $order->notes;
            $delivery->created_by = Yii::$app->user->id;
            if (!$delivery->save(false)) {
                throw new \Exception('Delivery creation failed: ' . json_encode($delivery->getErrors()));
            }

            $transaction->commit();

            Yii::$app->session->setFlash('success', 'Order confirmed and delivery created (ready for dispatch).');
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $order->id]);
    }

    /**
     * Change order status via POST (AJAX-friendly).
     */
    public function actionStatus(int $id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $order = $this->findModel($id);
        $newStatus = (int) (Yii::$app->request->post('status') ?? 0);
        $note = Yii::$app->request->post('note') ?? 'Status changed';

        if (!in_array($newStatus, [10, 20, 30, 40, 50, 60, 70, 80, 90], true)) {
            return ['success' => false, 'error' => 'Invalid status.'];
        }

        try {
            $this->changeOrderStatus($order->id, $newStatus, (int) Yii::$app->user->id, $note);
            return ['success' => true, 'new_status' => $newStatus];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Deletes an order (only when no delivery exists).
     */
    public function actionDelete(int $id)
    {
        $order = $this->findModel($id);
        if ($order->delivery !== null) {
            Yii::$app->session->setFlash('error', 'Cannot delete an order that already has a delivery.');
        } else {
            $order->delete();
            Yii::$app->session->setFlash('success', 'Order deleted.');
        }

        return $this->redirect(['index']);
    }

    /**
     * JSON endpoint: list active zones for the pricing preview dropdown.
     */
    public function actionZonesJson()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $zones = DeliveryZone::find()
            ->andWhere(['status' => DeliveryZone::STATUS_ACTIVE])
            ->orderBy(['zone_code' => SORT_ASC])
            ->all();

        return ['zones' => array_map(function ($z) {
            return [
                'id' => $z->id,
                'zone_code' => $z->zone_code,
                'name' => $z->name,
                'currency' => $z->currency,
            ];
        }, $zones)];
    }

    /**
     * JSON endpoint: pricing preview for a zone (used by the create form).
     */
    public function actionPricePreview()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $zoneId = (int) (Yii::$app->request->post('zone_id') ?? 0);
        $distanceKm = (float) (Yii::$app->request->post('distance_km') ?? 0);
        $weightKg = (float) (Yii::$app->request->post('weight_kg') ?? 0);
        $currency = Yii::$app->request->post('currency') ?? 'USD';

        if ($zoneId <= 0) {
            return ['success' => false, 'error' => 'Zone required.'];
        }

        $service = Yii::createObject(\common\services\PricingService::class);
        $service->distanceKm = $distanceKm > 0 ? $distanceKm : null;
        $service->weightKg = $weightKg > 0 ? $weightKg : null;

        try {
            $result = $service->calculate($zoneId, $currency);
            return ['success' => true, 'data' => $result];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function findModel(int $id): Order
    {
        if (($model = Order::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested order does not exist.');
    }

    private function changeOrderStatus(int $orderId, int $newStatus, int $changedBy, ?string $note = null): void
    {
        $order = Order::findOne($orderId);
        if ($order === null) {
            throw new \Exception("Order #{$orderId} not found.");
        }

        $oldStatus = (int) $order->status;
        if ($oldStatus === $newStatus) {
            return;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $order->status = $newStatus;
            if (!$order->save(false)) {
                throw new \Exception('Order status update failed: ' . json_encode($order->getErrors()));
            }
            $this->logOrderStatus($orderId, $oldStatus, $newStatus, $changedBy, $note);
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    private function logOrderStatus(int $orderId, ?int $oldStatus, int $newStatus, int $changedBy, ?string $note): void
    {
        $history = new OrderStatusHistory();
        $history->order_id = $orderId;
        $history->old_status = $oldStatus;
        $history->new_status = $newStatus;
        $history->changed_by = $changedBy;
        $history->note = $note;
        $history->changed_at = gmdate('Y-m-d H:i:s');
        $history->save(false);
    }

    private function generateOrderNumber(): string
    {
        $date = gmdate('Ymd');
        do {
            $number = 'ORD' . $date . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::find()->andWhere(['order_number' => $number])->exists());

        return $number;
    }

    private function generateTrackingNumber(): string
    {
        $date = gmdate('Ymd');
        do {
            $number = 'TRK' . $date . bin2hex(random_bytes(4));
        } while (Order::find()->andWhere(['tracking_number' => $number])->exists());

        return $number;
    }

    private function generateDeliveryCode(): string
    {
        $date = gmdate('Ymd');
        do {
            $code = 'DLV' . $date . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Delivery::find()->andWhere(['delivery_code' => $code])->exists());

        return $code;
    }
}
