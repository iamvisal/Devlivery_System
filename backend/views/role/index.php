<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $roleData */
/** @var yii\rbac\Permission[] $permissions */
/** @var bool $canManage */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Roles & Permissions';

$systemRoles = ['super_admin', 'admin', 'staff', 'driver'];
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Roles</span>
                <?php if ($canManage): ?>
                    <a class="btn btn-sm btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg"></i> New role</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Role</th>
                        <th>Users</th>
                        <th>Permissions</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($roleData as $row): ?>
                        <?php $role = $row['role']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= Html::encode($role->name) ?></div>
                                <div class="small text-muted"><?= Html::encode($role->description ?: '—') ?></div>
                            </td>
                            <td><span class="badge text-bg-secondary"><?= (int) $row['users'] ?></span></td>
                            <td><span class="badge text-bg-light border"><?= count($row['permissions']) ?> granted</span></td>
                            <td class="text-end">
                                <?php if ($canManage): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['update', 'name' => $role->name]) ?>"><i class="bi bi-pencil"></i></a>
                                    <?php if (!in_array($role->name, $systemRoles, true)): ?>
                                        <?= Html::beginForm(['delete', 'name' => $role->name], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('<i class="bi bi-trash"></i>', [
                                            'class' => 'btn btn-sm btn-outline-danger',
                                            'encode' => false,
                                            'data-confirm' => 'Delete role ' . $role->name . '?',
                                        ]) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold">All permissions (<?= count($permissions) ?>)</div>
            <div class="card-body">
                <?php foreach ($permissions as $permission): ?>
                    <span class="badge text-bg-light border me-1 mb-1" title="<?= Html::encode($permission->description) ?>">
                        <?= Html::encode($permission->name) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">How roles work</div>
            <div class="card-body small text-muted">
                <p>Permissions are enforced server-side on every request. A user receives permissions through their assigned role.</p>
                <ul class="mb-0">
                    <li><strong>super_admin</strong> — full access, including role management.</li>
                    <li><strong>admin</strong> — all operational access except role management.</li>
                    <li><strong>staff</strong> — dispatcher: orders, deliveries, customers, fleet read, payments.</li>
                    <li><strong>driver</strong> — driver portal only.</li>
                </ul>
                <p class="mt-3 mb-0">System roles cannot be deleted. Custom roles appear in the user role picker.</p>
            </div>
        </div>
    </div>
</div>
