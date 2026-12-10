<?php

use yii\db\Migration;

/**
 * Step 5: server-received timestamp for GPS fixes.
 *
 * `driver_locations.recorded_at` is the device clock (what the driver's
 * browser reported). `received_at` is the server clock (UTC, written by
 * the ingestion endpoint when the fix arrives) — the authoritative value
 * the live map uses for online/offline freshness.
 */
class m261210_000009_driver_locations_received_at extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            'driver_locations',
            'received_at',
            $this->dateTime()->notNull()->defaultValue(new \yii\db\Expression('CURRENT_TIMESTAMP'))
        );
    }

    public function safeDown()
    {
        $this->dropColumn('driver_locations', 'received_at');
    }
}
