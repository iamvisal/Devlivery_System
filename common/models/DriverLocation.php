<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $driver_id
 * @property string $latitude
 * @property string $longitude
 * @property string|null $accuracy
 * @property string|null $speed
 * @property string|null $heading
 * @property string $recorded_at
 * @property string $created_at
 * @property Driver $driver
 */
class DriverLocation extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%driver_locations}}';
    }

    public function rules(): array
    {
        return [
            [['driver_id', 'latitude', 'longitude', 'recorded_at'], 'required'],
            [['driver_id'], 'integer'],
            [['latitude'], 'number', 'min' => -90, 'max' => 90],
            [['longitude'], 'number', 'min' => -180, 'max' => 180],
            [['accuracy', 'speed'], 'number', 'min' => 0],
            [['heading'], 'number', 'min' => 0, 'max' => 360],
            [['recorded_at'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'driver_id' => 'Driver',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'accuracy' => 'Accuracy (m)',
            'speed' => 'Speed',
            'heading' => 'Heading',
            'recorded_at' => 'Recorded at',
        ];
    }

    public function getDriver(): ActiveQuery
    {
        return $this->hasOne(Driver::class, ['id' => 'driver_id']);
    }
}
