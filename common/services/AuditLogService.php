<?php

declare(strict_types=1);

namespace common\services;

use common\models\AuditLog;
use Yii;

/**
 * Writes immutable audit trail entries for sensitive operations.
 */
class AuditLogService
{
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): AuditLog {
        $log = new AuditLog();
        $log->user_id = $userId ?? $this->currentUserId();
        $log->action = $action;
        $log->entity_type = $entityType;
        $log->entity_id = $entityId;
        $log->old_values = $oldValues;
        $log->new_values = $newValues;
        $log->ip_address = $this->currentIp();
        $log->save(false);

        return $log;
    }

    private function currentUserId(): ?int
    {
        if (Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
            return (int) Yii::$app->user->id;
        }
        return null;
    }

    private function currentIp(): ?string
    {
        if (Yii::$app instanceof \yii\web\Application && Yii::$app->request instanceof \yii\web\Request) {
            return Yii::$app->request->userIP;
        }
        return null;
    }
}
