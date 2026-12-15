<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use common\models\Customer;
use yii\bootstrap5\Html;
use yii\grid\GridView;

$this->title = Yii::t('app', 'Customers');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm border-0 sr-card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
        <?= Html::a(Yii::t('app', 'Add Customer'), ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'attribute' => 'customer_code',
                    'label' => Yii::t('app', 'Code'),
                ],
                [
                    'attribute' => 'name',
                    'label' => Yii::t('app', 'Name'),
                ],
                [
                    'attribute' => 'phone',
                    'label' => Yii::t('app', 'Phone'),
                ],
                [
                    'attribute' => 'email',
                    'label' => Yii::t('app', 'Email'),
                    'format' => 'email',
                ],
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'label' => Yii::t('app', 'Status'),
                    'value' => static function (Customer $model): string {
                        $active = (int) $model->status === Customer::STATUS_ACTIVE;
                        $label = Customer::STATUS_MAP[$model->status] ?? $model->status;
                        return Html::tag('span', Yii::t('app', (string) $label), ['class' => 'badge rounded-pill ' . ($active ? 'bg-success' : 'bg-secondary')]);
                    },
                ],
                [
                    'attribute' => 'created_at',
                    'label' => Yii::t('app', 'Created'),
                    'format' => 'datetime',
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'header' => Yii::t('app', 'Actions'),
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'view' => static fn($url) => Html::a(Yii::t('app', 'View'), $url, ['class' => 'btn btn-sm btn-outline-secondary me-1 mb-1']),
                        'update' => static fn($url) => Html::a(Yii::t('app', 'Edit'), $url, ['class' => 'btn btn-sm btn-outline-primary me-1 mb-1']),
                        'delete' => static function ($url, Customer $model): string {
                            return Html::a(Yii::t('app', 'Delete'), $url, [
                                'class' => 'btn btn-sm btn-outline-danger mb-1',
                                'data' => [
                                    'confirm' => Yii::t('app', 'Delete customer "{name}"? This removes contacts and addresses too.', ['name' => $model->name]),
                                    'method' => 'post',
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
        </div>
    </div>
</div>
