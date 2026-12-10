<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\Customer;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

AppAsset::register($this);
$this->title = 'Customers';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Customers</h5>
        <?= Html::a('Add Customer', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'customer_code',
                'name',
                'phone',
                'email:email',
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function (Customer $model) {
                        $badge = $model->status === Customer::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', Customer::STATUS_MAP[$model->status] ?? $model->status, ['class' => 'badge ' . $badge]);
                    },
                ],
                'created_at:datetime',
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'delete' => function ($url, $model) {
                            return Html::a('Delete', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => [
                                    'confirm' => "Delete customer \"{$model->name}\"? This removes contacts and addresses too.",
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
