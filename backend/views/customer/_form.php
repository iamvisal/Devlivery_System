<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\CustomerForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNew;

$addressRows = $model->addresses;
if (count($addressRows) < 2) {
    $addressRows[] = ['id' => '', 'label' => '', 'address' => '', 'latitude' => '', 'longitude' => '', 'is_default' => 0];
}
$contactRows = $model->contacts;
if ($contactRows === []) {
    $contactRows[] = ['id' => '', 'contact_name' => '', 'phone' => '', 'relationship' => ''];
}
?>

<?php $form = ActiveForm::begin(['id' => 'customer-form', 'options' => ['class' => 'dms-order-form']]); ?>

<div class="row g-3">
    <div class="col-xl-8 d-flex flex-column gap-3">

        <!-- 1. Customer details -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">1</span> Customer details</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><?= $form->field($model, 'customer_name')->textInput(['maxlength' => true]) ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'phone')->textInput() ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'email')->input('email') ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'customer_code')->textInput(['maxlength' => true]) ?></div>
                    <div class="col-12"><?= $form->field($model, 'notes')->textarea(['rows' => 2]) ?></div>
                </div>
            </div>
        </section>

        <!-- 2. Addresses -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">2</span> Addresses</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover dms-table dms-form-items" style="min-width:760px">
                    <thead>
                    <tr>
                        <th scope="col">Label</th>
                        <th scope="col">Address</th>
                        <th scope="col">Latitude</th>
                        <th scope="col">Longitude</th>
                        <th scope="col" class="text-center">Default</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($addressRows as $i => $row): ?>
                        <tr>
                            <td>
                                <?= Html::hiddenInput("CustomerForm[addresses][{$i}][id]", $row['id'] ?? '') ?>
                                <?= Html::textInput("CustomerForm[addresses][{$i}][label]", $row['label'] ?? '', [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => 'Home / Office',
                                    'aria-label' => 'Address label for row ' . ($i + 1),
                                ]) ?>
                            </td>
                            <td><?= Html::textInput("CustomerForm[addresses][{$i}][address]", $row['address'] ?? '', [
                                'class' => 'form-control form-control-sm',
                                'aria-label' => 'Address for row ' . ($i + 1),
                            ]) ?></td>
                            <td><?= Html::textInput("CustomerForm[addresses][{$i}][latitude]", $row['latitude'] ?? '', [
                                'class' => 'form-control form-control-sm',
                                'aria-label' => 'Latitude for row ' . ($i + 1),
                            ]) ?></td>
                            <td><?= Html::textInput("CustomerForm[addresses][{$i}][longitude]", $row['longitude'] ?? '', [
                                'class' => 'form-control form-control-sm',
                                'aria-label' => 'Longitude for row ' . ($i + 1),
                            ]) ?></td>
                            <td class="text-center">
                                <?= Html::checkbox("CustomerForm[addresses][{$i}][is_default]", !empty($row['is_default']), [
                                    'value' => 1,
                                    'class' => 'form-check-input',
                                    'aria-label' => 'Default address for row ' . ($i + 1),
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 3. Contacts -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">3</span> Contacts</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover dms-table dms-form-items" style="min-width:560px">
                    <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Relationship</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($contactRows as $i => $row): ?>
                        <tr>
                            <td>
                                <?= Html::hiddenInput("CustomerForm[contacts][{$i}][id]", $row['id'] ?? '') ?>
                                <?= Html::textInput("CustomerForm[contacts][{$i}][contact_name]", $row['contact_name'] ?? '', [
                                    'class' => 'form-control form-control-sm',
                                    'aria-label' => 'Contact name for row ' . ($i + 1),
                                ]) ?>
                            </td>
                            <td><?= Html::textInput("CustomerForm[contacts][{$i}][phone]", $row['phone'] ?? '', [
                                'class' => 'form-control form-control-sm',
                                'aria-label' => 'Contact phone for row ' . ($i + 1),
                            ]) ?></td>
                            <td><?= Html::textInput("CustomerForm[contacts][{$i}][relationship]", $row['relationship'] ?? '', [
                                'class' => 'form-control form-control-sm',
                                'aria-label' => 'Contact relationship for row ' . ($i + 1),
                            ]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Summary + actions -->
    <div class="col-xl-4">
        <aside class="card dms-panel dms-form-summary">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Summary</h2>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <div class="dms-callout">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div>Customer codes are generated automatically when left blank.</div>
                </div>
                <p class="dms-meta mb-0">Addresses and contacts are saved together with the customer.</p>
            </div>
            <div class="card-footer d-grid gap-2">
                <?= Html::submitButton(
                    '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Create customer' : 'Save changes'),
                    ['class' => 'btn btn-primary', 'encode' => false]
                ) ?>
                <?= Html::a('Cancel', $isNew ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-light']) ?>
            </div>
        </aside>
    </div>
</div>

<?php ActiveForm::end(); ?>
