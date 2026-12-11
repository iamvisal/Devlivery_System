<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Performance indexes for high-traffic delivery tables.
 *
 * Idempotent: every index creation is guarded by a check against
 * INFORMATION_SCHEMA.STATISTICS, and every table/column is verified to
 * exist before touching it. Safe to re-apply; skips any table or column
 * that does not exist in the current schema.
 *
 * Notes on redundancy:
 *   - Columns that are already the leftmost prefix of a UNIQUE or PRIMARY
 *     key (e.g. `payments.payway_tran_id`, `user_sessions.token_hash`) are
 *     not re-indexed.
 *   - Columns already covered by an existing FK/composite index with the
 *     same leftmost prefix are not re-indexed (e.g. `driver_locations`
 *     already has (driver_id, recorded_at)).
 *
 * Migration: m261211_100000_add_performance_indexes
 */
class m261211_100000_add_performance_indexes extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $db = Yii::$app->db;

        // ------------------------------------------------------------------
        // orders
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-orders-status-created-at', 'orders', ['status', 'created_at']);
        $this->createIndexIfMissing('idx-orders-customer-created-at', 'orders', ['customer_id', 'created_at']);
        // 'barcode', 'origin_warehouse_id', 'destination_warehouse_id' do not
        // exist on orders — skipped intentionally.

        // ------------------------------------------------------------------
        // deliveries
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-deliveries-status-scheduled-at', 'deliveries', ['status', 'scheduled_at']);
        $this->createIndexIfMissing('idx-deliveries-status-delivered-at', 'deliveries', ['status', 'delivered_at']);
        $this->createIndexIfMissing('idx-deliveries-order-id-status', 'deliveries', ['order_id', 'status']);

        // ------------------------------------------------------------------
        // delivery_assignments  (column is `status`, not `assignment_status`)
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-delivery-assignments-driver-status', 'delivery_assignments', ['driver_id', 'status']);
        $this->createIndexIfMissing('idx-delivery-assignments-delivery-status', 'delivery_assignments', ['delivery_id', 'status']);

        // ------------------------------------------------------------------
        // delivery_status_history
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-delivery-history-delivery-created-at', 'delivery_status_history', ['delivery_id', 'created_at']);

        // ------------------------------------------------------------------
        // drivers  (vehicle_type exists via m261211_000002)
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-drivers-status-availability', 'drivers', ['status', 'availability']);
        if ($this->columnExists('drivers', 'vehicle_type')) {
            $this->createIndexIfMissing('idx-drivers-status-availability-vehicle-type', 'drivers', ['status', 'availability', 'vehicle_type']);
        }

        // ------------------------------------------------------------------
        // driver_locations  (recorded_at + received_at both exist)
        // ------------------------------------------------------------------
        // (driver_id, recorded_at) already exists as idx-driver-locations-time.
        $this->createIndexIfMissing('idx-driver-locations-driver-received-at', 'driver_locations', ['driver_id', 'received_at']);

        // ------------------------------------------------------------------
        // payments
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-payments-status-paid-at', 'payments', ['status', 'paid_at']);
        $this->createIndexIfMissing('idx-payments-method-status', 'payments', ['payment_method', 'status']);
        $this->createIndexIfMissing('idx-payments-delivery-status', 'payments', ['delivery_id', 'status']);

        // ------------------------------------------------------------------
        // customers  (customer_type exists via m261210_000011)
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-customers-phone', 'customers', ['phone']);
        $this->createIndexIfMissing('idx-customers-status-created-at', 'customers', ['status', 'created_at']);
        if ($this->columnExists('customers', 'customer_type')) {
            $this->createIndexIfMissing('idx-customers-type-status', 'customers', ['customer_type', 'status']);
        }

        // ------------------------------------------------------------------
        // warehouse_scan_logs  (table does not exist in this schema — skipped)
        // ------------------------------------------------------------------

        // ------------------------------------------------------------------
        // notifications  (read_at exists; status index exists as (user_id, status))
        // ------------------------------------------------------------------
        if ($this->columnExists('notifications', 'read_at')) {
            $this->createIndexIfMissing('idx-notifications-user-read-created', 'notifications', ['user_id', 'read_at', 'created_at']);
        }

        // ------------------------------------------------------------------
        // audit_logs
        // ------------------------------------------------------------------
        $this->createIndexIfMissing('idx-audit-logs-created-at', 'audit_logs', ['created_at']);
        // (entity_type, entity_id) already exists as idx-audit-logs-entity — skipped.

        // ------------------------------------------------------------------
        // user_sessions  (token_hash is already UNIQUE — skipped)
        // ------------------------------------------------------------------
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $indexes = [
            'idx-orders-status-created-at' => 'orders',
            'idx-orders-customer-created-at' => 'orders',
            'idx-deliveries-status-scheduled-at' => 'deliveries',
            'idx-deliveries-status-delivered-at' => 'deliveries',
            'idx-deliveries-order-id-status' => 'deliveries',
            'idx-delivery-assignments-driver-status' => 'delivery_assignments',
            'idx-delivery-assignments-delivery-status' => 'delivery_assignments',
            'idx-delivery-history-delivery-created-at' => 'delivery_status_history',
            'idx-drivers-status-availability' => 'drivers',
            'idx-drivers-status-availability-vehicle-type' => 'drivers',
            'idx-driver-locations-driver-received-at' => 'driver_locations',
            'idx-payments-status-paid-at' => 'payments',
            'idx-payments-method-status' => 'payments',
            'idx-payments-delivery-status' => 'payments',
            'idx-customers-phone' => 'customers',
            'idx-customers-status-created-at' => 'customers',
            'idx-customers-type-status' => 'customers',
            'idx-notifications-user-read-created' => 'notifications',
            'idx-audit-logs-created-at' => 'audit_logs',
        ];

        foreach ($indexes as $name => $table) {
            $this->dropIndexIfExists($name, $table);
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Create an index only when the table, all columns, and the index name
     * do not already exist. Skips silently on any missing table/column.
     *
     * @param string $name    index name
     * @param string $table   table name (no prefix; {{%}} is added internally)
     * @param string[] $columns column names
     */
    private function createIndexIfMissing(string $name, string $table, array $columns): void
    {
        if (!$this->tableExists($table)) {
            return;
        }
        foreach ($columns as $column) {
            if (!$this->columnExists($table, $column)) {
                return;
            }
        }
        if ($this->indexExists($name, $table)) {
            return;
        }

        $this->createIndex($name, '{{%' . $table . '}}', $columns);
    }

    /**
     * Drop an index only when it exists and the table exists.
     *
     * @param string $name  index name
     * @param string $table table name (no prefix; {{%}} is added internally)
     */
    private function dropIndexIfExists(string $name, string $table): void
    {
        if (!$this->tableExists($table)) {
            return;
        }
        if (!$this->indexExists($name, $table)) {
            return;
        }

        $this->dropIndex($name, '{{%' . $table . '}}');
    }

    /**
     * Check whether a table exists in the current schema.
     */
    private function tableExists(string $table): bool
    {
        $schema = Yii::$app->db->getTableSchema('{{%' . $table . '}}', true);
        return $schema !== null;
    }

    /**
     * Check whether a column exists on a table.
     */
    private function columnExists(string $table, string $column): bool
    {
        $schema = Yii::$app->db->getTableSchema('{{%' . $table . '}}', true);
        if ($schema === null) {
            return false;
        }
        return isset($schema->columns[$column]);
    }

    /**
     * Check whether an index with the given name exists on a table.
     * Uses INFORMATION_SCHEMA.STATISTICS so it works reliably on MySQL 8.
     */
    private function indexExists(string $name, string $table): bool
    {
        $db = Yii::$app->db;
        $tableName = '{{%' . $table . '}}';

        // Resolve the actual (un-prefixed) table name for INFORMATION_SCHEMA.
        $realTable = $this->resolveTableName($table);
        if ($realTable === null) {
            return false;
        }

        // Extract database name from DSN (mysql:host=...;dbname=mydb;...)
        $dsnParts = [];
        foreach (explode(';', $db->dsn) as $part) {
            $kv = explode('=', $part, 2);
            if (isset($kv[1])) {
                $dsnParts[strtolower(trim($kv[0]))] = trim($kv[1]);
            }
        }
        $dbname = $dsnParts['dbname'] ?? '';

        $row = (new \yii\db\Query())
            ->select(['INDEX_NAME'])
            ->from('INFORMATION_SCHEMA.STATISTICS')
            ->where(['TABLE_SCHEMA' => $dbname, 'TABLE_NAME' => $realTable, 'INDEX_NAME' => $name])
            ->one($db);

        return $row !== false && $row !== null;
    }

    /**
     * Resolve a prefixed table reference to the real MySQL table name.
     * Yii's {{%orders}} with tablePrefix='' resolves to `orders`.
     */
    private function resolveTableName(string $table): ?string
    {
        $schema = Yii::$app->db->getTableSchema('{{%' . $table . '}}', true);
        if ($schema === null) {
            return null;
        }
        return $schema->name ?? $table;
    }
}
