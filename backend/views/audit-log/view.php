<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\AuditLog $model */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Audit entry #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Audit Logs', 'url' => ['index']];
$this->params['breadcrumbs'][] = '#' . $model->id;

$fmt = Yii::$app->formatter;
$userName = $model->user?->getDisplayName();

$isEmpty = static fn (mixed $v): bool => $v === null || $v === '' || $v === [];

$renderValues = static function (mixed $values): string {
    if ($values === null || $values === '' || $values === []) {
        return '<span class="dms-muted-text">—</span>';
    }
    if (is_array($values)) {
        $json = json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return '<pre class="dms-json">' . Html::encode((string) $json) . '</pre>';
    }
    return '<span class="dms-code">' . Html::encode((string) $values) . '</span>';
};

$scalar = static function (mixed $v): string {
    if ($v === null) {
        return '<span class="dms-muted-text">null</span>';
    }
    if (is_bool($v)) {
        return $v ? 'true' : 'false';
    }
    if (is_scalar($v)) {
        return Html::encode((string) $v);
    }
    return '<span class="dms-json-inline">' . Html::encode((string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</span>';
};

// Display-only field-by-field comparison when both sides are arrays.
$old = $model->old_values;
$new = $model->new_values;
$changes = [];
if (is_array($old) && is_array($new)) {
    foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
        $o = $old[$key] ?? null;
        $n = $new[$key] ?? null;
        if ($o !== $n) {
            $changes[$key] = [$o, $n];
        }
    }
}
?>

<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="dms-code"><?= Html::encode($model->action) ?></span>
        <span class="dms-muted-text"><?= Html::encode($fmt->asDatetime($model->created_at)) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-light" href="<?= Url::to(['index']) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to logs</a>
    </div>
</div>

<div class="row g-3">

    <div class="col-lg-4">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Entry <span class="dms-muted-text fw-normal">#<?= (int) $model->id ?></span></h2>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="detail-label">Action</div>
                        <div class="detail-value"><span class="dms-code"><?= Html::encode($model->action) ?></span></div>
                    </div>
                    <div>
                        <div class="detail-label">Entity</div>
                        <div class="detail-value"><?= Html::encode((string) $model->entity_type) ?><?= $model->entity_id ? ' <span class="dms-muted-text">#' . Html::encode((string) $model->entity_id) . '</span>' : '' ?></div>
                    </div>
                    <div>
                        <div class="detail-label">User</div>
                        <div class="detail-value">
                            <?php if ($userName === null): ?>
                                <span class="dms-muted-text">System</span>
                            <?php else: ?>
                                <span class="dms-person">
                                    <span class="dms-person-avatar"><?= Html::encode(mb_strtoupper(mb_substr((string) $userName, 0, 1))) ?></span>
                                    <span class="dms-person-name"><?= Html::encode($userName) ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">IP address</div>
                        <div class="detail-value copy-value"><?= Html::encode($model->ip_address ?: '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">When</div>
                        <div class="detail-value">
                            <?= Html::encode($fmt->asDate($model->created_at)) ?>
                            <div class="dms-meta"><?= Html::encode($fmt->asTime($model->created_at, 'medium')) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8 d-flex flex-column gap-3">

        <?php if ($changes !== []): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Changes <span class="dms-panel-count"><?= count($changes) ?></span></h2>
                </div>
                <div class="table-responsive">
                    <table class="table dms-table dms-list-table" style="min-width:520px">
                        <thead>
                        <tr>
                            <th scope="col">Field</th>
                            <th scope="col">Old</th>
                            <th scope="col">New</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($changes as $field => [$o, $n]): ?>
                            <tr>
                                <td class="copy-value"><?= Html::encode((string) $field) ?></td>
                                <td class="dms-diff-old"><?= $scalar($o) ?></td>
                                <td class="dms-diff-new"><?= $scalar($n) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card dms-panel h-100">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title">Old values</h2>
                    </div>
                    <div class="card-body"><?= $renderValues($model->old_values) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card dms-panel h-100">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title">New values</h2>
                    </div>
                    <div class="card-body"><?= $renderValues($model->new_values) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>