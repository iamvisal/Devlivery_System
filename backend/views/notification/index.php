<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $filter */
/** @var int $unread */
/** @var bool $canManage */

use common\enums\NotificationType;
use yii\bootstrap5\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

$this->title = 'Notification Center';

$typeBadge = static fn (string $type): string => match ($type) {
    NotificationType::ASSIGNMENT => 'primary',
    NotificationType::STATUS => 'info',
    NotificationType::PAYMENT => 'success',
    default => 'secondary',
};
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div class="btn-group" role="group">
        <a class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= Url::to(['index']) ?>">All</a>
        <a class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= Url::to(['index', 'filter' => 'unread']) ?>">
            Unread <?= $unread > 0 ? '<span class="badge text-bg-danger">' . (int) $unread . '</span>' : '' ?>
        </a>
        <a class="btn btn-sm <?= $filter === 'read' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= Url::to(['index', 'filter' => 'read']) ?>">Read</a>
    </div>
    <div class="d-flex gap-2">
        <?php if ($unread > 0): ?>
            <?= Html::beginForm(['mark-all-read'], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-check2-all"></i> Mark all read', ['class' => 'btn btn-sm btn-outline-secondary', 'encode' => false]) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
        <?php if ($canManage): ?>
            <a class="btn btn-sm btn-primary" href="<?= Url::to(['compose']) ?>"><i class="bi bi-send"></i> Send notification</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        <?php
        $models = $dataProvider->getModels();
        ?>
        <?php if ($models === []): ?>
            <div class="list-group-item text-center text-muted py-5">No notifications to display.</div>
        <?php endif; ?>
        <?php foreach ($models as $notification): ?>
            <?php /** @var common\models\Notification $notification */ ?>
            <div class="list-group-item d-flex gap-3 <?= $notification->isRead() ? '' : 'bg-light' ?>">
                <div class="pt-1">
                    <span class="badge text-bg-<?= $typeBadge($notification->type) ?>">
                        <?= Html::encode(NotificationType::labels()[$notification->type] ?? $notification->type) ?>
                    </span>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="fw-semibold <?= $notification->isRead() ? 'text-muted' : '' ?>">
                            <?= Html::encode($notification->title) ?>
                            <?php if (!$notification->isRead()): ?><span class="badge text-bg-primary ms-1">New</span><?php endif; ?>
                        </div>
                        <div class="small text-muted text-nowrap"><?= Html::encode(Yii::$app->formatter->asDatetime($notification->created_at)) ?></div>
                    </div>
                    <div class="mt-1"><?= nl2br(Html::encode($notification->message)) ?></div>
                </div>
                <?php if (!$notification->isRead()): ?>
                    <div>
                        <?= Html::beginForm(['mark-read', 'id' => $notification->id], 'post') ?>
                        <?= Html::submitButton('<i class="bi bi-check2"></i>', [
                            'class' => 'btn btn-sm btn-outline-secondary',
                            'encode' => false,
                            'title' => 'Mark as read',
                        ]) ?>
                        <?= Html::endForm() ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($dataProvider->getPagination()->getPageCount() > 1): ?>
        <div class="card-body">
            <?= LinkPager::widget(['pagination' => $dataProvider->getPagination()]) ?>
        </div>
    <?php endif; ?>
</div>
