<?php

declare(strict_types=1);

namespace backend\models;

use common\enums\VehicleStatus;
use common\models\Vehicle;
use common\services\VehicleService;
use yii\base\Model;

class VehicleForm extends Model
{
    public ?int $id = null;
    public string $plate_number = '';
    public string $vehicle_type = '';
    public string $model = '';
    public string $status = VehicleStatus::AVAILABLE;
    public bool $isNew = true;

    public function rules(): array
    {
        return [
            [['plate_number', 'vehicle_type', 'status'], 'required'],
            [['plate_number'], 'string', 'max' => 30],
            [['vehicle_type'], 'string', 'max' => 50],
            [['model'], 'string', 'max' => 100],
            [['status'], 'in', 'range' => VehicleStatus::values()],
            [['plate_number'], 'unique', 'targetClass' => Vehicle::class, 'targetAttribute' => 'plate_number', 'filter' => $this->id ? ['<>', 'id', $this->id] : null],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'plate_number' => 'Plate number',
            'vehicle_type' => 'Vehicle type',
            'model' => 'Model',
            'status' => 'Status',
        ];
    }

    public function initFromVehicle(Vehicle $vehicle): void
    {
        $this->id = (int) $vehicle->id;
        $this->isNew = false;
        $this->plate_number = $vehicle->plate_number;
        $this->vehicle_type = $vehicle->vehicle_type;
        $this->model = (string) $vehicle->model;
        $this->status = $vehicle->status;
    }

    public function save(): Vehicle
    {
        $data = [
            'plate_number' => $this->plate_number,
            'vehicle_type' => $this->vehicle_type,
            'model' => $this->model,
            'status' => $this->status,
        ];

        $service = new VehicleService();
        if ($this->isNew) {
            return $service->create($data);
        }
        $vehicle = Vehicle::findOne((int) $this->id);
        if ($vehicle === null) {
            throw new \yii\web\NotFoundHttpException('Vehicle not found.');
        }
        return $service->update($vehicle, $data);
    }
}
