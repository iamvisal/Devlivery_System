<?php

declare(strict_types=1);

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\rbac\Role;

class RoleForm extends Model
{
    public string $name = '';
    public string $description = '';
    public array|string $permissions = [];
    public bool $isNew = true;

    public function beforeValidate(): bool
    {
        if (!is_array($this->permissions)) {
            $this->permissions = [];
        }
        return parent::beforeValidate();
    }

    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'match', 'pattern' => '/^[a-z][a-z0-9_]{2,63}$/', 'message' => 'Use lowercase letters, numbers and underscores (3-64 chars).'],
            [['description'], 'string', 'max' => 255],
            [['permissions'], 'safe'],
            [['permissions'], 'validatePermissions'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Role key',
            'description' => 'Description',
            'permissions' => 'Permissions',
        ];
    }

    public function validatePermissions(string $attribute): void
    {
        foreach ($this->permissions as $permission) {
            if (!is_string($permission) || Yii::$app->authManager->getPermission($permission) === null) {
                $this->addError($attribute, 'Unknown permission selected.');
                return;
            }
        }
    }

    public function initFromRole(Role $role): void
    {
        $this->name = $role->name;
        $this->description = (string) $role->description;
        $this->permissions = array_keys(Yii::$app->authManager->getPermissionsByRole($role->name));
        $this->isNew = false;
    }

    public function save(): Role
    {
        $auth = Yii::$app->authManager;

        if ($this->isNew) {
            if ($auth->getRole($this->name) !== null) {
                $this->addError('name', 'A role with this key already exists.');
                throw \common\exceptions\ValidationException::fromErrors($this->getErrors());
            }
            $role = $auth->createRole($this->name);
            $role->description = $this->description;
            $auth->add($role);
        } else {
            $role = $auth->getRole($this->name);
            if ($role === null) {
                throw new \yii\web\NotFoundHttpException('Role not found.');
            }
            $role->description = $this->description;
            $auth->update($this->name, $role);
            foreach ($auth->getChildren($this->name) as $child) {
                $auth->removeChild($role, $child);
            }
        }

        foreach ($this->permissions as $permissionName) {
            $permission = $auth->getPermission($permissionName);
            if ($permission !== null) {
                $auth->addChild($role, $permission);
            }
        }

        Yii::$app->cache->delete('rbac');
        return $role;
    }
}
