<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\User $model */

use common\enums\UserStatus;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'User: ' . $model->username;

$canManage = Yii::$app->user->can('users.manage');
$isSelf = (int) $model->id === (int) Yii::$app->user->id;
$fmt = Yii::$app->formatter;
$statusBadge = match ((int) $model->status) {
    UserStatus::ACTIVE => 'success',
    UserStatus::BLOCKED => 'danger',
    default => 'secondary',
};
$display = (string) ($model->profile?->full_name ?: $model->username);
$roleNames = $model->getRoleNames();

// Permissions summary (same lookup as before), grouped by prefix for display only.
$permissions = [];
foreach ($roleNames as $roleName) {
    foreach (Yii::$app->authManager->getPermissionsByRole($roleName) as $permission) {
        $permissions[$permission->name] = $permission->name;
    }
}
ksort($permissions);
$groups = [];
foreach ($permissions as $p) {
    $groups[str_contains($p, '.') ? explode('.', $p, 2)[0] : 'other'][] = $p;
}
?>

<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= $statusBadge ?>"><?= Html::encode(UserStatus::label((int) $model->status)) ?></span>
        <span class="dms-muted-text">Created <?= Html::encode($fmt->asDate($model->created_at)) ?></span>
        <?php if ($isSelf): ?><span class="badge text-bg-light">You</span><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['update', 'id' => $model->id]) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
            <?php if (!$isSelf): ?>
                <?= Html::beginForm(['delete', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
                <?= Html::submitButton('<i class="bi bi-trash3" aria-hidden="true"></i> Delete', ['class' => 'btn btn-outline-danger', 'encode' => false, 'data-confirm' => 'Delete this user?']) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card dms-panel">
            <div class="dms-profile-hero">
                <span class="dms-profile-avatar"><?= Html::encode(mb_strtoupper(mb_substr($display, 0, 1))) ?></span>
                <div class="min-w-0">
                    <div class="dms-profile-name"><?= Html::encode($display) ?></div>
                    <div class="dms-meta"><?= Html::encode($model->username) ?></div>
                </div>
            </div>
            <div class="card-body border-top">
                <div class="dms-facts dms-facts-2">
                    <div>
                        <div class="detail-label">Username</div>
                        <div class="detail-value"><?= Html::encode($model->username) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Email</div>
                        <div class="detail-value text-break"><?= Html::encode($model->email) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Full name</div>
                        <div class="detail-value"><?= Html::encode($model->profile?->full_name ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Phone</div>
                        <div class="detail-value"><?= Html::encode($model->profile?->phone ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Status</div>
                        <div class="detail-value"><span class="badge text-bg-<?= $statusBadge ?>"><?= Html::encode(UserStatus::label((int) $model->status)) ?></span></div>
                    </div>
                    <div>
                        <div class="detail-label">Roles</div>
                        <div class="detail-value d-flex flex-wrap gap-1">
                            <?php foreach ($roleNames as $role): ?>
                                <span class="badge text-bg-dark"><?= Html::encode($role) ?></span>
                            <?php endforeach; ?>
                            <?php if ($roleNames === []): ?><span class="dms-muted-text">None</span><?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Created</div>
                        <div class="detail-value"><?= Html::encode($fmt->asDatetime($model->created_at)) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Last updated</div>
                        <div class="detail-value"><?= Html::encode($fmt->asDatetime($model->updated_at)) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Permissions summary <span class="dms-panel-count"><?= count($permissions) ?></span></h2>
            </div>
            <div class="card-body">
                <?php if ($permissions === []): ?>
                    <p class="dms-muted-text mb-0">No permissions.</p>
                <?php else: ?>
                    <div class="dms-perm-groups">
                        <?php foreach ($groups as $group => $items): ?>
                            <div class="dms-perm-group">
                                <div class="dms-perm-title"><?= Html::encode(str_replace(['-', '_'], ' ', $group)) ?></div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($items as $permission): ?>
                                        <span class="badge text-bg-light"><?= Html::encode($permission) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Linked records</h2>
            </div>
            <div class="card-body">
                <?php if ($model->driver !== null && $model->driver->deleted_at === null): ?>
                    <div class="dms-callout">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        <div>
                            <div class="detail-label">Driver profile</div>
                            <div class="detail-value copy-value"><?= Html::encode($model->driver->license_number) ?></div>
                            <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/driver/view', 'id' => $model->driver->id]) ?>">Open driver</a></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dms-empty py-3">
                        <i class="bi bi-person-dash" aria-hidden="true"></i>
                        This user has no active driver profile.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>