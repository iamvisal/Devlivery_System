<?php

declare(strict_types=1);

/**
 * ABA PayWay / Bakong KHQR settings list.
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 */

use backend\controllers\PaywaySettingController;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'PayWay & Bakong Settings');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm border-0 sr-card">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            <?= Yii::t('app', 'Secret values are masked (only last 4 chars shown). Re-type the full value to change a secret.') ?>
            <code>payway_gateway_api_key</code>, <code>payway_rsa_public_key</code>, <code>aba_payway_secret</code>, <code>bakong_khqr_secret_key</code>.
        </p>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th style="min-width:220px;"><?= Yii::t('app', 'Key') ?></th>
                    <th style="min-width:120px;"><?= Yii::t('app', 'Group') ?></th>
                    <th class="text-end" style="min-width:180px;"><?= Yii::t('app', 'Value') ?></th>
                    <th style="min-width:120px;"><?= Yii::t('app', 'Update') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($provider->getModels() as $model): ?>
                    <tr>
                        <td>
                            <code><?= Html::encode($model->setting_key) ?></code>
                            <div class="text-muted small"><?= Html::encode($model->description ?? '') ?></div>
                        </td>
                        <td>
                            <span class="badge bg-secondary rounded-pill"><?= Html::encode($model->group_name) ?></span>
                            <?php if ($model->is_secret): ?>
                                <span class="badge bg-danger rounded-pill ms-1"><?= Yii::t('app', 'SECRET') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><code><?= Html::encode(PaywaySettingController::maskValue($model->setting_key, (string) $model->setting_value)) ?></code></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary update-setting"
                                    data-key="<?= Html::encode($model->setting_key) ?>"
                                    data-secret="<?= $model->is_secret ? '1' : '0' ?>"
                                    data-current="<?= Html::encode((string) $model->setting_value) ?>">
                                <?= $model->is_secret ? Yii::t('app', 'Set secret') : Yii::t('app', 'Edit') ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($provider->getCount() === 0): ?>
                    <tr>
                        <td colspan="4" class="text-muted text-center py-4"><?= Yii::t('app', 'No settings found.') ?></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="setting-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="setting-modal-title"><?= Yii::t('app', 'Update setting') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
            </div>
            <form id="setting-form" method="post">
                <div class="modal-body">
                    <?= Html::csrfMetaTags() ?>
                    <input type="hidden" name="Setting[setting_key]" id="setting-key">
                    <div class="mb-3">
                        <label class="form-label" id="setting-label" for="setting-label-view"><?= Yii::t('app', 'Key') ?></label>
                        <input type="text" class="form-control" id="setting-label-view" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" id="setting-value-label" for="setting-value"><?= Yii::t('app', 'Value') ?></label>
                        <input type="text" class="form-control" name="Setting[setting_value]" id="setting-value" autocomplete="new-password">
                        <div class="form-text" id="setting-hint"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= Yii::t('app', 'Cancel') ?></button>
                    <button type="submit" class="btn btn-primary" id="setting-save"><?= Yii::t('app', 'Save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$updateUrl = Url::toRoute(['payway-setting/update']);
$this->registerJs('var SATYA_PAYWAY_SETTING_UPDATE_URL = ' . json_encode($updateUrl, JSON_THROW_ON_ERROR) . '; window.KAMPU_PAYWAY_I18N = ' . json_encode([
    'enterFullSecret' => Yii::t('app', 'Enter full value (masked on save)'),
    'newValueFull' => Yii::t('app', 'New value (full)'),
    'value' => Yii::t('app', 'Value'),
    'secretHint' => Yii::t('app', 'Secret fields are masked on display. Type the full value; it will be stored in full.'),
    'plainHint' => Yii::t('app', 'Stored as-is.'),
    'updatePrefix' => Yii::t('app', 'Update '),
    'saveSecret' => Yii::t('app', 'Save secret'),
    'save' => Yii::t('app', 'Save'),
    'saving' => Yii::t('app', 'Saving...'),
    'updateFailed' => Yii::t('app', 'Update failed.'),
    'requestFailed' => Yii::t('app', 'Request failed.'),
], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . ';', \yii\web\View::POS_END);
$this->registerJs(file_get_contents(__DIR__ . '/index.js'), \yii\web\View::POS_END);
?>


