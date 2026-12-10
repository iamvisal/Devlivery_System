<?php

use yii\db\Migration;

/**
 * Step 4: delivery status machine (13 statuses).
 *
 * `deliveries.status` was a legacy 8-value map; the dispatch/delivery
 * execution flow needs 13. The column stays SMALLINT, so no DDL is
 * required — this migration only remaps any historical rows so old
 * values keep their meaning in the new map:
 *
 *   old 20 (assigned)          -> 40  assigned
 *   old 30 (picked_up)        -> 70  picked_up
 *   old 40 (out_for_delivery) -> 80  in_transit
 *   old 50 (delivered)        -> 100 delivered
 *   old 60 (failed)           -> 110 failed
 *   old 70 (cancelled)        -> 130 cancelled
 *   old 80 (returned)         -> 120 returned
 *   old 10 (pending)          -> 10  pending (unchanged)
 *
 * Sentinel values (9000+) are outside the smallint range the app ever
 * writes, so the two-pass remap cannot collide. On a fresh database the
 * remap is a no-op (rows only hold 10).
 */
class m261210_000008_delivery_status_machine extends Migration
{
    private const REMAP = [
        20 => 40,
        30 => 70,
        40 => 80,
        50 => 100,
        60 => 110,
        70 => 130,
        80 => 120,
    ];

    public function up()
    {
        foreach (self::REMAP as $old => $new) {
            $this->update('deliveries', ['status' => 9000 + $old], ['status' => $old]);
        }
        foreach (self::REMAP as $old => $new) {
            $this->update('deliveries', ['status' => $new], ['status' => 9000 + $old]);
        }
    }

    public function down()
    {
        foreach (self::REMAP as $old => $new) {
            $this->update('deliveries', ['status' => 9000 + $new], ['status' => $new]);
        }
        foreach (self::REMAP as $old => $new) {
            $this->update('deliveries', ['status' => $old], ['status' => 9000 + $new]);
        }
    }
}
