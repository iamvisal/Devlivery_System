<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Customer $model */

use backend\assets\AppAsset;
use common\models\Customer;
use common\models\CustomerAddress;
use common\models\CustomerContact;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Customer: ' . Html::encode($model->customer_code);
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->name) ?></h5>
        <div>
            <?= Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm me-2']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => "Delete customer \"{$model->name}\"?", 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Customer Code</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->customer_code) ?></dd>
                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->name) ?></dd>
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->phone) ?></dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->email ?? '—') ?></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= $model->status === Customer::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary' ?>">
                            <?= Customer::STATUS_MAP[$model->status] ?? $model->status ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3 bg-light">
                    <h6 class="mb-3">Notes</h6>
                    <p><?= nl2br(Html::encode($model->notes ?? '—')) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-lg-2 g-4">
    <!-- Contacts -->
    <div class="col">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Contacts</h6>
                <?= Html::a('Add Contact', ['contact-create', 'customerId' => $model->id], ['class' => 'btn btn-light btn-sm']) ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($model->contacts)): ?>
                    <div class="p-3 text-center text-muted small">No contacts yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Name</th><th>Relationship</th><th>Phone</th><th class="text-end">Default</th><th class="text-end" style="width: 110px">Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($model->contacts as $contact): ?>
                                <tr>
                                    <td><?= Html::encode($contact->name) ?></td>
                                    <td><?= Html::encode($contact->relationship ?? '—') ?></td>
                                    <td><?= Html::encode($contact->phone) ?></td>
                                    <td class="text-end">
                                        <span class="badge bg-<?= $contact->is_default === CustomerContact::IS_DEFAULT ? 'success' : 'light' ?> text-<?= $contact->is_default === CustomerContact::IS_DEFAULT ? 'white' : 'dark' ?>">
                                            <?= $contact->is_default === CustomerContact::IS_DEFAULT ? 'Yes' : 'No' ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?= Html::a('Delete', ['contact-delete', 'id' => $contact->id], [
                                            'class' => 'btn btn-sm btn-outline-danger',
                                            'data' => ['confirm' => 'Delete this contact?', 'method' => 'post'],
                                        ]) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Addresses -->
    <div class="col">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Saved Addresses</h6>
                <?= Html::a('Add Address', ['address-create', 'customerId' => $model->id], ['class' => 'btn btn-light btn-sm']) ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($model->addresses)): ?>
                    <div class="p-3 text-center text-muted small">No addresses saved.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Label</th><th>Address</th><th class="text-center">Type</th>
                                    <th class="text-center">Primary</th><th class="text-center">Lat / Lng</th><th class="text-end" style="width: 110px">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($model->addresses as $address): ?>
                                <tr>
                                    <td><?= Html::encode($address->label ?? '—') ?></td>
                                    <td><?= Html::encode($address->address_text) ?></td>
                                    <td class="text-center small">
                                        <span class="badge bg-<?= $address->is_primary === CustomerAddress::IS_PRIMARY ? 'dark' : 'primary' ?>">
                                            <?= $address->is_primary === CustomerAddress::IS_PRIMARY ? 'Primary' : 'Secondary' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $address->is_primary === CustomerAddress::IS_PRIMARY ? 'success' : 'secondary' ?>">
                                            <?= $address->is_primary === CustomerAddress::IS_PRIMARY ? 'Yes' : 'No' ?>
                                        </span>
                                    </td>
                                    <td class="text-center small">
                                        <?= $address->latitude !== null && $address->longitude !== null
                                            ? number_format((float)$address->latitude, 4) . ', ' . number_format((float)$address->longitude, 4)
                                            : '—' ?>
                                    </td>
                                    <td class="text-end">
                                        <?= Html::a('Delete', ['address-delete', 'id' => $address->id], [
                                            'class' => 'btn btn-sm btn-outline-danger',
                                            'data' => ['confirm' => 'Delete this address?', 'method' => 'post'],
                                        ]) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
