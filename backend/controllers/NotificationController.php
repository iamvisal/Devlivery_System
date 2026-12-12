<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\NotificationForm;
use common\models\Notification;
use common\services\NotificationService;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class NotificationController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'mark-read', 'mark-all-read'], 'allow' => true, 'roles' => ['notifications.view']],
            ['actions' => ['compose'], 'allow' => true, 'roles' => ['notifications.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Notification Center';
        $this->params['breadcrumbs'][] = 'Notifications';

        $userId = (int) Yii::$app->user->id;
        $filter = (string) Yii::$app->request->get('filter', '');
        if (!in_array($filter, ['', 'unread', 'read'], true)) {
            $filter = '';
        }

        $query = Notification::find()
            ->alias('n')
            ->andWhere(['n.user_id' => $userId])
            ->orderBy(['n.id' => SORT_DESC]);

        if ($filter === 'unread') {
            $query->andWhere(['n.read_at' => null]);
        } elseif ($filter === 'read') {
            $query->andWhere(['not', ['n.read_at' => null]]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'filter' => $filter,
            'unread' => (new NotificationService())->unreadCount($userId),
            'canManage' => Yii::$app->user->can('notifications.manage'),
        ]);
    }

    public function actionMarkRead(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }
        $notification = $this->findOwn((int) $id);
        (new NotificationService())->markRead($notification);

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionMarkAllRead(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }
        $count = (new NotificationService())->markAllRead((int) Yii::$app->user->id);
        Yii::$app->session->setFlash('success', $count > 0 ? "Marked {$count} notification(s) as read." : 'You have no unread notifications.');

        return $this->redirect(['index']);
    }

    public function actionCompose(): Response|string
    {
        $this->title = 'Send notification';
        $this->params['breadcrumbs'][] = ['label' => 'Notifications', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Compose';

        $model = new NotificationForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $service = new NotificationService();
            $actorId = (int) Yii::$app->user->id;

            if ($model->audience === 'all') {
                $count = $service->notifyAll($model->title, $model->message, $model->type, $actorId);
            } else {
                $count = $service->notifyRoles($model->roles, $model->title, $model->message, $model->type, $actorId);
            }

            Yii::$app->session->setFlash('success', "Notification queued for {$count} recipient(s).");
            return $this->redirect(['index']);
        }

        return $this->render('compose', ['model' => $model]);
    }

    private function findOwn(int $id): Notification
    {
        $notification = Notification::findOne(['id' => $id, 'user_id' => (int) Yii::$app->user->id]);
        if ($notification === null) {
            throw new NotFoundHttpException('Notification not found.');
        }
        return $notification;
    }
}
