<?php

declare(strict_types=1);

namespace common\services;

use common\enums\NotificationType;
use common\enums\UserStatus;
use common\models\Notification;
use common\models\User;
use Yii;
use yii\db\Query;

/**
 * Creates persisted per-user notifications.
 *
 * There is no nullable "broadcast" notification: system-wide messages are
 * fanned out into one row per active recipient as required by the schema.
 */
class NotificationService
{
    public function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $type = NotificationType::SYSTEM,
    ): Notification {
        $notification = new Notification();
        $notification->user_id = $userId;
        $notification->title = $title;
        $notification->message = $message;
        $notification->type = $type;
        $notification->save(false);

        return $notification;
    }

    /**
     * @param string|string[] $roles
     * @return int number of notifications created
     */
    public function notifyRoles(
        string|array $roles,
        string $title,
        string $message,
        string $type = NotificationType::SYSTEM,
        ?int $exceptUserId = null,
    ): int {
        $roles = (array) $roles;
        if ($roles === []) {
            return 0;
        }

        $userIds = [];
        foreach ($roles as $role) {
            foreach (Yii::$app->authManager->getUserIdsByRole($role) as $id) {
                $userIds[(int) $id] = (int) $id;
            }
        }

        if ($exceptUserId !== null) {
            unset($userIds[$exceptUserId]);
        }

        if ($userIds === []) {
            return 0;
        }

        $activeIds = (new Query())
            ->select('id')
            ->from('{{%users}}')
            ->where(['id' => array_values($userIds), 'status' => UserStatus::ACTIVE, 'deleted_at' => null])
            ->column(Yii::$app->db);

        foreach ($activeIds as $id) {
            $this->notifyUser((int) $id, $title, $message, $type);
        }

        return count($activeIds);
    }

    /**
     * Fan out one notification to every active user.
     */
    public function notifyAll(
        string $title,
        string $message,
        string $type = NotificationType::SYSTEM,
        ?int $exceptUserId = null,
    ): int {
        $query = User::find()
            ->select('id')
            ->andWhere(['status' => UserStatus::ACTIVE, 'deleted_at' => null]);
        if ($exceptUserId !== null) {
            $query->andWhere(['<>', 'id', $exceptUserId]);
        }

        $count = 0;
        foreach ($query->column() as $id) {
            $this->notifyUser((int) $id, $title, $message, $type);
            $count++;
        }
        return $count;
    }

    public function markRead(Notification $notification): bool
    {
        if ($notification->read_at !== null) {
            return true;
        }
        $notification->read_at = gmdate('Y-m-d H:i:s');
        return $notification->save(false, ['read_at']);
    }

    public function markAllRead(int $userId): int
    {
        return Notification::updateAll(
            ['read_at' => gmdate('Y-m-d H:i:s')],
            ['user_id' => $userId, 'read_at' => null],
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) Notification::find()
            ->andWhere(['user_id' => $userId, 'read_at' => null])
            ->count();
    }
}
