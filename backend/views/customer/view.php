<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Customer $model */
/** @var common\models\Order[] $orders */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$canManage = Yii::$app->user->can('customers.manage');
$fmt = Yii::$app->formatter;
$initial = static fn (?string $name): string => $name ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
$orderCount = count($orders);
?>

<!-- Header: customer meta and actions -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="copy-value"><?= Html::encode($model->customer_code) ?></span>
        <span class="dms-muted-text">
            Added <?= Html::encode($fmt->asDatetime($model->created_at)) ?>
        </span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['update', 'id' => $model->id]) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
            <?= Html::beginForm(['delete', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-trash3" aria-hidden="true"></i> Delete', [
                'class' => 'btn btn-outline-danger',
                'encode' => false,
                'data-confirm' => 'Delete this customer?',
            ]) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <!-- Customer facts: first on mobile, right column on desktop -->
    <div class="col-lg-4 order-lg-2 d-flex flex-column gap-3">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Customer</h2>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="detail-label">Name</div>
                        <div class="detail-value fw-semibold"><?= Html::encode($model->customer_name) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Code</div>
                        <div class="detail-value"><span class="copy-value"><?= Html::encode($model->customer_code) ?></span></div>
                    </div>
                    <div>
                        <div class="detail-label">Phone</div>
                        <div class="detail-value"><?= Html::encode($model->phone ?: '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Email</div>
                        <div class="detail-value text-break"><?= Html::encode($model->email ?: '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Notes</div>
                        <div class="detail-value"><?= nl2br(Html::encode($model->notes ?: '—')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main column: addresses, contacts, recent orders -->
    <div class="col-lg-8 order-lg-1 d-flex flex-column gap-3">

        <!-- Addresses -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Addresses
                    <?php if ($model->addresses !== []): ?>
                        <span class="dms-panel-count"><?= count($model->addresses) ?></span>
                    <?php endif; ?>
                </h2>
                <?php if ($canManage): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/customer-address/create', 'customer_id' => $model->id]) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add address</a>
                <?php endif; ?>
            </div>

            <?php if ($model->addresses === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    No addresses recorded.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:680px">
                        <thead>
                        <tr>
                            <th scope="col">Label</th>
                            <th scope="col">Address</th>
                            <th scope="col">Coordinates</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($model->addresses as $address): ?>
                            <tr>
                                <td>
                                    <span class="fw-semibold"><?= Html::encode($address->label) ?></span>
                                    <?php if ((int) $address->is_default === 1): ?>
                                        <span class="badge text-bg-primary ms-1">Default</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= nl2br(Html::encode($address->address)) ?></td>
                                <td class="text-nowrap">
                                    <?php if ($address->latitude && $address->longitude): ?>
                                        <span class="copy-value"><?= Html::encode($address->latitude . ', ' . $address->longitude) ?></span>
                                    <?php else: ?>
                                        <span class="dms-muted-text">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap dms-col-actions">
                                    <?php if ($canManage): ?>
                                        <a class="btn btn-sm btn-outline-secondary dms-btn-icon" href="<?= Url::to(['/customer-address/update', 'id' => $address->id]) ?>" title="Edit address <?= $address->label ?>"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span></a>
                                        <?= Html::beginForm(['/customer-address/delete', 'id' => $address->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', [
                                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                                            'encode' => false,
                                            'title' => 'Delete address ' . $address->label,
                                            'data-confirm' => 'Remove this address?',
                                        ]) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Contacts -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Contacts
                    <?php if ($model->contacts !== []): ?>
                        <span class="dms-panel-count"><?= count($model->contacts) ?></span>
                    <?php endif; ?>
                </h2>
                <?php if ($canManage): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/customer-contact/create', 'customer_id' => $model->id]) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add contact</a>
                <?php endif; ?>
            </div>

            <?php if ($model->contacts === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                    No contacts recorded.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:560px">
                        <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Relationship</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($model->contacts as $contact): ?>
                            <tr>
                                <td>
                                    <span class="dms-person">
                                        <span class="dms-person-avatar"><?= Html::encode($initial($contact->contact_name)) ?></span>
                                        <span class="dms-person-name"><?= Html::encode($contact->contact_name) ?></span>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= Html::encode($contact->phone ?: '—') ?></td>
                                <td><?= Html::encode($contact->relationship ?: '—') ?></td>
                                <td class="text-end text-nowrap dms-col-actions">
                                    <?php if ($canManage): ?>
                                        <a class="btn btn-sm btn-outline-secondary dms-btn-icon" href="<?= Url::to(['/customer-contact/update', 'id' => $contact->id]) ?>" title="Edit contact <?= $contact->contact_name ?>"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span></a>
                                        <?= Html::beginForm(['/customer-contact/delete', 'id' => $contact->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', [
                                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                                            'encode' => false,
                                            'title' => 'Delete contact ' . $contact->contact_name,
                                            'data-confirm' => 'Remove this contact?',
                                        ]) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent orders -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Recent orders
                    <?php if ($orderCount > 0): ?>
                        <span class="dms-panel-count" title="Orders shown on this page"><?= $orderCount ?></span>
                        <span class="dms-muted-text fw-normal">shown</span>
                    <?php endif; ?>
                </h2>
                <?php if (Yii::$app->user->can('orders.manage')): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/order/create', 'customer_id' => $model->id]) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New order</a>
                <?php endif; ?>
            </div>

            <?php if ($orders === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    No orders yet.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:720px">
                        <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col">Created</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <a class="dms-order-link" href="<?= Url::to(['/order/view', 'id' => $order->id]) ?>"><?= Html::encode($order->order_number) ?></a>
                                </td>
                                <td>
                                    <span class="badge text-bg-<?= Html::encode($order->getStatusBadge()) ?>"><?= Html::encode($order->getStatusLabel()) ?></span>
                                </td>
                                <td class="text-end dms-num fw-semibold">$<?= number_format((float) $order->total_amount, 2) ?></td>
                                <td class="text-nowrap">
                                    <?= Html::encode($fmt->asDate($order->created_at)) ?>
                                    <div class="dms-meta"><?= Html::encode($fmt->asTime($order->created_at, 'short')) ?></div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-light" href="<?= Url::to(['/order/view', 'id' => $order->id]) ?>" title="View order <?= $order->order_number ?>">View</a>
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
