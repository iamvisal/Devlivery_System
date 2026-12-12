<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Shared behaviour for the driver portal. Every action requires the
 * `driver.access` permission, and delivery-scoped actions are limited to the
 * authenticated driver's own deliveries.
 */
abstract class BaseController extends Controller
{
    public $layout = 'main';

    /**
     * Page title used by views that do not set their own.
     */
    public string $title = '';

    /**
     * View params collected by controller actions.
     */
    public array $params = [];

    /**
     * Bridge controller-level title/params onto the view before rendering.
     */
    public function render($view, $params = []): string
    {
        if ($this->title !== '') {
            $this->view->title = $this->title;
        }
        $this->view->params = array_merge($this->view->params, $this->params);

        return parent::render($view, $params);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => $this->accessRules(),
            ],
        ];
    }

    /**
     * @return array AccessControl rules.
     */
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['driver.access']],
        ];
    }

    /**
     * The driver profile linked to the signed-in user account.
     */
    protected function currentDriver(): Driver
    {
        $userId = (int) Yii::$app->user->id;
        $driver = Driver::find()
            ->andWhere(['user_id' => $userId, 'deleted_at' => null])
            ->one();
        if ($driver === null) {
            throw new ForbiddenHttpException('No driver profile is linked to your account. Contact dispatch.');
        }

        return $driver;
    }

    /**
     * Load a delivery that belongs to the authenticated driver.
     *
     * @param bool $requireActive require the driver's assignment to still be open
     *                            (used for status changes)
     */
    protected function findOwnDelivery(int $id, bool $requireActive = false): Delivery
    {
        $driver = $this->currentDriver();

        $assignment = DeliveryAssignment::find()
            ->andWhere(['delivery_id' => $id, 'driver_id' => (int) $driver->id]);
        if ($requireActive) {
            $assignment->andWhere(['unassigned_at' => null]);
        }

        if (!$assignment->exists()) {
            throw new NotFoundHttpException('Delivery not found, or it is not assigned to you.');
        }

        $delivery = Delivery::findOne(['id' => $id]);
        if ($delivery === null) {
            throw new NotFoundHttpException('Delivery not found.');
        }

        return $delivery;
    }
}
