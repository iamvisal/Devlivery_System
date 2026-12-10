<?php

declare(strict_types=1);

/**
 * ABA PayWay / Bakong KHQR settings list (Step 6).
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 */

use backend\controllers\PaywaySettingController;
use yii\bootstrap5\Html;

$this->title = 'PayWay & Bakong Settings';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0">PayWay &amp; Bakong KHQR Settings</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Secret values (<code>payway_gateway_api_key</code>,
            <code>payway_rsa_public_key</code>, <code>aba_payway_secret</code>,
            <code>bakong_khqr_secret_key</code>) are masked — only the last 4
            characters are shown. Re-type the full value to change a secret.
        </p>

        <table class="table table-hover align-middle">
            <thead class="table-light">
            <tr>
                <th style="width: 30%">Key</th>
                <th>Group</th>
                <th class="text-end" style="width: 26%">Value (masked for secrets)</th>
                <th style="width: 20%">Update</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($provider->getModels() as $model): ?>
                <tr>
                    <td>
                        <code><?= \yii\helpers\Html::encode($model->setting_key) ?></code>
                        <div class="text-muted small">
                            <?= \yii\helpers\Html::encode($model->description ?? '') ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge bg-secondary"><?= \yii\helpers\Html::encode($model->group_name) ?></span>
                        <?= $model->is_secret ? ' <span class="badge bg-danger text-white xs">SECRET</span>' : '' ?>
                    </td>
                    <td class="text-end">
                        <code><?= \yii\helpers\Html::encode(PaywaySettingController::maskValue($model->setting_key, (string) $model->setting_value)) ?></code>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary update-setting"
                                data-key="<?= \yii\helpers\Html::encode($model->setting_key) ?>"
                                data-secret="<?= $model->is_secret ? '1' : '0' ?>"
                                data-current="<?= \yii\helpers\Html::encode((string) $model->setting_value) ?>">
                            <?= $model->is_secret ? 'Set secret' : 'Edit' ?>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($provider->getCount() === 0): ?>
                <tr>
                    <td colspan="4" class="text-muted text-center py-3">No settings found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="setting-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="setting-modal-title">Update setting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="setting-form" method="post">
                <div class="modal-body">
                    <?= \yii\helpers\Html::csrfMetaTags() ?>
                    <input type="hidden" name="Setting[setting_key]" id="setting-key">
                    <div class="mb-3">
                        <label class="form-label" id="setting-label">Key</label>
                        <input type="text" class="form-control" id="setting-label-view" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" id="setting-value-label">Value</label>
                        <input type="text" class="form-control" name="Setting[setting_value]" id="setting-value"
                               autocomplete="new-password">
                        <div class="form-text" id="setting-hint"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="setting-save">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$updateUrl = \yii\helpers\Url::toRoute(['payway-setting/update']);
$this->registerJs('var SATYA_PAYWAY_SETTING_UPDATE_URL = ' . json_encode($updateUrl, JSON_THROW_ON_ERROR) . ';', \yii\web\View::POS_END);
$this->registerJs(file_get_contents(__DIR__ . '/index.js'), \yii\web\View::POS_END);
?>
