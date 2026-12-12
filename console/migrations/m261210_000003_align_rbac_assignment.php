<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Aligns the canonical Yii2 RBAC tables with the application schema:
 * - auth_assignment.user_id becomes BIGINT to match users.id;
 * - a real FK is added to users;
 * - RBAC tables are converted to utf8mb4.
 *
 * The auth_* tables themselves are created by Yii's vendor migration; this
 * migration must never recreate them. MariaDB refuses to convert a column used
 * by a foreign key, so the vendor FKs are dropped and recreated around the
 * charset conversion.
 */
class m261210_000003_align_rbac_assignment extends Migration
{
    private array $rbacForeignKeys = [
        ['auth_item', 'auth_item_ibfk_1'],
        ['auth_item_child', 'auth_item_child_ibfk_1'],
        ['auth_item_child', 'auth_item_child_ibfk_2'],
        ['auth_assignment', 'auth_assignment_ibfk_1'],
    ];

    public function up(): void
    {
        if ($this->db->getTableSchema('auth_assignment', true) === null) {
            throw new \RuntimeException('Run the Yii RBAC migrations before this migration.');
        }
        if ($this->db->getTableSchema('users', true) === null) {
            throw new \RuntimeException('The users table must exist before aligning RBAC.');
        }

        foreach ($this->rbacForeignKeys as [$table, $constraint]) {
            $this->dropForeignKeyIfExists($table, $constraint);
        }
        $this->dropForeignKeyIfExists('auth_assignment', 'fk_auth_assignment_user');

        $this->execute('ALTER TABLE auth_assignment MODIFY user_id BIGINT NOT NULL');
        $this->execute('ALTER TABLE auth_rule CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->execute('ALTER TABLE auth_item CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->execute('ALTER TABLE auth_item_child CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->execute('ALTER TABLE auth_assignment CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        // Recreate the standard Yii RBAC constraints.
        $this->addForeignKey('auth_item_ibfk_1', '{{%auth_item}}', 'rule_name', '{{%auth_rule}}', 'name', 'SET NULL', 'CASCADE');
        $this->addForeignKey('auth_item_child_ibfk_1', '{{%auth_item_child}}', 'parent', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');
        $this->addForeignKey('auth_item_child_ibfk_2', '{{%auth_item_child}}', 'child', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');
        $this->addForeignKey('auth_assignment_ibfk_1', '{{%auth_assignment}}', 'item_name', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');

        // Application-level FK required by the blueprint.
        $this->addForeignKey('fk_auth_assignment_user', '{{%auth_assignment}}', 'user_id', '{{%users}}', 'id', 'CASCADE', 'CASCADE');
    }

    public function down(): void
    {
        if ($this->db->getTableSchema('auth_assignment', true) === null) {
            return;
        }

        $this->dropForeignKeyIfExists('auth_assignment', 'fk_auth_assignment_user');
        foreach ($this->rbacForeignKeys as [$table, $constraint]) {
            $this->dropForeignKeyIfExists($table, $constraint);
        }

        $this->execute('ALTER TABLE auth_rule CONVERT TO CHARACTER SET utf8 COLLATE utf8_unicode_ci');
        $this->execute('ALTER TABLE auth_item CONVERT TO CHARACTER SET utf8 COLLATE utf8_unicode_ci');
        $this->execute('ALTER TABLE auth_item_child CONVERT TO CHARACTER SET utf8 COLLATE utf8_unicode_ci');
        $this->execute('ALTER TABLE auth_assignment CONVERT TO CHARACTER SET utf8 COLLATE utf8_unicode_ci');
        $this->execute('ALTER TABLE auth_assignment MODIFY user_id VARCHAR(64) NOT NULL');

        $this->addForeignKey('auth_item_ibfk_1', '{{%auth_item}}', 'rule_name', '{{%auth_rule}}', 'name', 'SET NULL', 'CASCADE');
        $this->addForeignKey('auth_item_child_ibfk_1', '{{%auth_item_child}}', 'parent', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');
        $this->addForeignKey('auth_item_child_ibfk_2', '{{%auth_item_child}}', 'child', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');
        $this->addForeignKey('auth_assignment_ibfk_1', '{{%auth_assignment}}', 'item_name', '{{%auth_item}}', 'name', 'CASCADE', 'CASCADE');
    }

    private function dropForeignKeyIfExists(string $table, string $constraint): void
    {
        $exists = (int) $this->db->createCommand(
            'SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :constraint',
            [':table' => $table, ':constraint' => $constraint],
        )->queryScalar();

        if ($exists > 0) {
            $this->dropForeignKey($constraint, '{{%' . $table . '}}');
        }
    }
}
