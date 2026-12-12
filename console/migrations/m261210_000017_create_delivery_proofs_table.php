<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000017_create_delivery_proofs_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%delivery_proofs}}', [
            'id' => $this->bigPrimaryKey(),
            'delivery_id' => $this->bigInteger()->notNull(),
            'proof_type' => $this->string(30)->notNull(),
            'file_path' => $this->string(512)->notNull(),
            'recipient_name' => $this->string(150)->null(),
            'recipient_phone' => $this->string(30)->null(),
            'uploaded_by' => $this->bigInteger()->notNull(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_delivery_proofs_delivery', '{{%delivery_proofs}}', 'delivery_id');
        $this->createIndex('idx_delivery_proofs_uploaded_by', '{{%delivery_proofs}}', 'uploaded_by');
        $this->addForeignKey(
            'fk_delivery_proofs_delivery',
            '{{%delivery_proofs}}',
            'delivery_id',
            '{{%deliveries}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_delivery_proofs_user',
            '{{%delivery_proofs}}',
            'uploaded_by',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_delivery_proofs_user', '{{%delivery_proofs}}');
        $this->dropForeignKey('fk_delivery_proofs_delivery', '{{%delivery_proofs}}');
        $this->dropTable('{{%delivery_proofs}}');
    }
}
