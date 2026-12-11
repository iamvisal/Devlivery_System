<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%drivers}}`.
 *
 * A delivery driver linked to a staff user account.
 */
class Driver extends ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Inactive", 10 => "Active"];
    const AVAILABILITY_UNAVAILABLE = 0;
    const AVAILABILITY_AVAILABLE = 10;
    const AVAILABILITY_ON_DELIVERY = 20;
    const AVAILABILITY_MAP = [0 => "Unavailable", 10 => "Available", 20 => "On delivery"];

    /** @inheritdoc */
    const VEHICLE_TYPE_MOTO = 'moto';
    const VEHICLE_TYPE_TUKTUK = 'tuktuk';
    const VEHICLE_TYPE_VAN = 'van';

    /** Driver -> default max simultaneous active deliveries (capacity). */
    private const DEFAULT_CAPACITY_BY_TYPE = [
        self::VEHICLE_TYPE_MOTO => 3,
        self::VEHICLE_TYPE_TUKTUK => 6,
        self::VEHICLE_TYPE_VAN => 15,
    ];

    /** Human-readable vehicle type labels (English source, translated via Yii::t). */
    private const VEHICLE_TYPE_LABELS = [
        self::VEHICLE_TYPE_MOTO => 'Moto',
        self::VEHICLE_TYPE_TUKTUK => 'TukTuk',
        self::VEHICLE_TYPE_VAN => 'Van',
    ];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%drivers}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'integer'],
            ['user_id', 'required'],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['driver_code', 'trim'],
            ['driver_code', 'required'],
            ['driver_code', 'string', 'max' => 20],
            ['driver_code', 'unique'],
            ['license_number', 'trim'],
            ['license_number', 'string', 'max' => 50],
            ['status', 'in', 'range' => [0,10]],
            ['availability', 'in', 'range' => [0,10,20]],
            ['vehicle_type', 'trim'],
            ['vehicle_type', 'string', 'max' => 20],
            ['vehicle_type', 'in', 'range' => [self::VEHICLE_TYPE_MOTO, self::VEHICLE_TYPE_TUKTUK, self::VEHICLE_TYPE_VAN]],
            ['max_active_deliveries', 'integer'],
            ['max_active_deliveries', 'default', 'value' => null],
            ['max_weight_kg', 'number'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'user_id' => 'User Id',
            'driver_code' => 'Driver Code',
            'license_number' => 'License Number',
            'status' => 'Status',
            'availability' => 'Availability',
            'vehicle_type' => 'Vehicle Type',
            'max_active_deliveries' => 'Max Active Deliveries',
            'max_weight_kg' => 'Max Weight (kg)',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At'
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }


    /**
     * Relation: user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Relation: vehicleAssignments
     */
    public function getVehicleAssignments()
    {
        return $this->hasMany(DriverVehicle::class, ['driver_id' => 'id']);
    }

    // ------------------------------------------------------------------
    // Vehicle type + capacity helpers (Step 7)
    // ------------------------------------------------------------------

    /**
     * Return vehicle_type => label pairs for dropdowns, translated via
     * Yii::t('app', ...).
     *
     * @return string[]
     */
    public static function getVehicleTypeOptions(): array
    {
        $out = [];
        foreach (self::VEHICLE_TYPE_LABELS as $type => $label) {
            $out[$type] = Yii::t('app', $label);
        }
        return $out;
    }

    /**
     * The default maximum simultaneous active deliveries for this driver's
     * vehicle type (moto = 3, tuktuk = 6, van = 15). Falls back to 1.
     */
    public static function defaultCapacityForType(?string $vehicleType): int
    {
        return self::DEFAULT_CAPACITY_BY_TYPE[$vehicleType ?? self::VEHICLE_TYPE_MOTO] ?? 1;
    }

    /**
     * Count of this driver's currently active deliveries (assignments with
     * status ACTIVE on non-terminal deliveries).
     */
    public function getActiveDeliveryCount(): int
    {
        return (int) DeliveryAssignment::find()
            ->alias('da')
            ->leftJoin('{{%deliveries}} d', 'd.id = da.delivery_id')
            ->where([
                'da.driver_id' => $this->id,
                'da.status' => DeliveryAssignment::STATUS_ACTIVE,
            ])
            ->andWhere(['not in', 'd.status', Delivery::TERMINAL_STATUSES])
            ->count('da.id');
    }

    /**
     * The driver's effective capacity: the stored max_active_deliveries if
     * set, otherwise the default for their vehicle type.
     */
    public function getEffectiveCapacity(): int
    {
        return (int) ($this->max_active_deliveries ?? self::defaultCapacityForType($this->vehicle_type));
    }

    /**
     * Whether the driver can accept `$count` more simultaneous deliveries:
     * active, available, and within max_active_deliveries.
     */
    public function canAcceptMoreDeliveries(int $count = 1): bool
    {
        if ((int) $this->status !== self::STATUS_ACTIVE) {
            return false;
        }
        if (!in_array((int) $this->availability, [self::AVAILABILITY_AVAILABLE, self::AVAILABILITY_ON_DELIVERY], true)) {
            return false;
        }
        return ($this->getActiveDeliveryCount() + $count) <= $this->getEffectiveCapacity();
    }

    /**
     * Relation: activeDeliveries (driver-scoped, for dashboards).
     */
    public function getActiveDeliveries()
    {
        return $this->hasMany(Delivery::class, ['id' => 'delivery_id'])
            ->viaTable('{{%delivery_assignments}}', ['driver_id' => 'id'])
            ->andWhere(['{{%delivery_assignments}}.status' => DeliveryAssignment::STATUS_ACTIVE])
            ->andWhere(['not in', '{{%deliveries}}.status', Delivery::TERMINAL_STATUSES]);
    }

    /**
     * Relation: locationSessions
     */
    public function getLocationSessions()
    {
        return $this->hasMany(DriverLocationSession::class, ['driver_id' => 'id']);
    }

    /**
     * Relation: cashCollections
     */
    public function getCashCollections()
    {
        return $this->hasMany(DriverCashCollection::class, ['driver_id' => 'id']);
    }

}