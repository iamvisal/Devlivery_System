<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\AuditLog;
use common\models\User;
use Yii;
use yii\helpers\ArrayHelper;

class AuditLogController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['audit.view']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Audit Logs';
        $this->params['breadcrumbs'][] = 'Audit logs';

        $search = Yii::$app->request->get();
        $dataProvider = (new AuditLog())->search($search);

        $users = User::find()
            ->with('profile')
            ->orderBy(['username' => SORT_ASC])
            ->all();

        $entityTypes = AuditLog::find()
            ->select('entity_type')
            ->distinct()
            ->orderBy(['entity_type' => SORT_ASC])
            ->column();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => $search,
            'userOptions' => ArrayHelper::map($users, 'id', static fn (User $u) => $u->getDisplayName()),
            'entityTypes' => array_combine($entityTypes, $entityTypes),
        ]);
    }

    public function actionView(int $id): string
    {
        $model = $this->findModel(AuditLog::class, $id);
        $this->title = 'Audit entry #' . $model->id;
        $this->params['breadcrumbs'][] = ['label' => 'Audit logs', 'url' => ['index']];
        $this->params['breadcrumbs'][] = '#' . $model->id;

        return $this->render('view', ['model' => $model]);
    }
}
