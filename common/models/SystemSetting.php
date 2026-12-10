<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%system_settings}}`.
 *
 * System configuration key/value store (non-secret + secret flags).
 */
class SystemSetting extends ActiveRecord
{
    const GROUP_GENERAL = "general";
    const GROUP_DELIVERY = "delivery";
    const GROUP_ABA_PAYWAY = "aba_payway";
    const GROUP_BAKONG = "bakong";
    const GROUP_PAYMENT = "payment";
    const IS_NOT_SECRET = 0;
    const IS_SECRET = 1;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%system_settings}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['setting_key', 'trim'],
            ['setting_key', 'required'],
            ['setting_key', 'string', 'max' => 100],
            ['setting_key', 'unique'],
            ['setting_value', 'safe'],
            ['group_name', 'trim'],
            ['group_name', 'string', 'max' => 50],
            ['group_name', 'in', 'range' => ['general','delivery','aba_payway','bakong','payment']],
            ['is_secret', 'in', 'range' => [0,1]],
            ['description', 'trim'],
            ['description', 'string', 'max' => 255],
            ['updated_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'setting_key' => 'Setting Key',
            'setting_value' => 'Setting Value',
            'group_name' => 'Group Name',
            'is_secret' => 'Is Secret',
            'description' => 'Description',
            'updated_by' => 'Updated By',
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
     * Relation: updatedBy
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Returns the value of a setting key, or null when unset.
     * (Named `getValue` to avoid colliding with Component::get().)
     */
    public static function getValue(string $key): ?string
    {
        $row = static::findOne(['setting_key' => $key]);

        return $row === null ? null : $row->setting_value;
    }

}