<?php

declare(strict_types=1);

namespace backend\models;

use common\enums\DriverAvailability;
use common\enums\UserStatus;
use common\models\Driver;
use common\models\User;
use common\services\DriverService;
use yii\base\Model;

class DriverForm extends Model
{
    public ?int $id = null;
    public string $username = '';
    public string $email = '';
    public string $full_name = '';
    public string $phone = '';
    public int $status = UserStatus::ACTIVE;
    public string $license_number = '';
    public string $license_expiry = '';
    public string $availability_status = DriverAvailability::AVAILABLE;
    public string $password = '';
    public string $password_repeat = '';
    public bool $isNew = true;

    public function rules(): array
    {
        return [
            [['username', 'email', 'full_name', 'license_number', 'availability_status', 'status'], 'required'],
            [['username'], 'match', 'pattern' => '/^[a-zA-Z0-9._-]{3,64}$/'],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['full_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['license_number'], 'string', 'max' => 50],
            [['license_expiry'], 'date', 'format' => 'php:Y-m-d'],
            [['availability_status'], 'in', 'range' => DriverAvailability::values()],
            [['status'], 'in', 'range' => UserStatus::values()],
            [['username'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'username', 'filter' => $this->existingUserIdFilter()],
            [['email'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'email', 'filter' => $this->existingUserIdFilter()],
            [['license_number'], 'unique', 'targetClass' => Driver::class, 'targetAttribute' => 'license_number', 'filter' => $this->id ? ['<>', 'id', $this->id] : null],
            [['password'], 'string', 'min' => 8, 'max' => 72],
            [['password'], 'required', 'when' => fn (self $model): bool => $model->isNew],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Username',
            'email' => 'Email',
            'full_name' => 'Full name',
            'phone' => 'Phone',
            'status' => 'Account status',
            'license_number' => 'License number',
            'license_expiry' => 'License expiry',
            'availability_status' => 'Availability',
            'password' => 'Password',
            'password_repeat' => 'Confirm password',
        ];
    }

    public function initFromDriver(Driver $driver): void
    {
        $this->id = (int) $driver->id;
        $this->isNew = false;
        $user = $driver->user;
        $this->username = $user?->username ?? '';
        $this->email = $user?->email ?? '';
        $this->full_name = $user?->profile?->full_name ?? '';
        $this->phone = $user?->profile?->phone ?? '';
        $this->status = (int) ($user?->status ?? UserStatus::ACTIVE);
        $this->license_number = $driver->license_number;
        $this->license_expiry = $driver->license_expiry ?? '';
        $this->availability_status = $driver->availability_status;
    }

    public function save(): Driver
    {
        $data = [
            'username' => $this->username,
            'email' => $this->email,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'status' => $this->status,
            'license_number' => $this->license_number,
            'license_expiry' => $this->license_expiry,
            'availability_status' => $this->availability_status,
            'password' => $this->password,
        ];

        $service = new DriverService();
        if ($this->isNew) {
            return $service->create($data);
        }

        $driver = Driver::findOne((int) $this->id);
        if ($driver === null) {
            throw new \yii\web\NotFoundHttpException('Driver not found.');
        }
        return $service->update($driver, $data, $this->password !== '' ? $this->password : null);
    }

    private function existingUserIdFilter(): ?array
    {
        if ($this->id === null) {
            return null;
        }
        $driver = Driver::findOne((int) $this->id);
        return $driver ? ['<>', 'id', (int) $driver->user_id] : null;
    }
}
