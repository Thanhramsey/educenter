<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinanceLedgers extends Migration
{
    public function up()
    {
        $id = ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true];
        $ref = ['type' => 'BIGINT', 'unsigned' => true];
        $nullableRef = ['type' => 'BIGINT', 'unsigned' => true, 'null' => true];
        $user = ['type' => 'INT', 'unsigned' => true];
        $nullableUser = ['type' => 'INT', 'unsigned' => true, 'null' => true];
        $dt = ['type' => 'DATETIME'];

        $this->forge->addField([
            'actor_id' => $user, 'operation' => ['type' => 'VARCHAR', 'constraint' => 50],
            'request_key' => ['type' => 'CHAR', 'constraint' => 32], 'payload_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'result_type' => ['type' => 'VARCHAR', 'constraint' => 50], 'result_id' => $ref, 'created_at' => $dt,
        ]);
        $this->forge->addKey(['actor_id', 'operation', 'request_key'], true);
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('operation_requests', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'student_id' => $ref, 'document_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'generation_key' => ['type' => 'VARCHAR', 'constraint' => 150], 'due_on' => ['type' => 'DATE'],
            'state' => ['type' => 'VARCHAR', 'constraint' => 24], 'snapshot' => ['type' => 'LONGTEXT'],
            'created_at' => $dt, 'created_by' => $user, 'posted_at' => ['type' => 'DATETIME', 'null' => true],
            'posted_by' => $nullableUser, 'voided_at' => ['type' => 'DATETIME', 'null' => true],
            'voided_by' => $nullableUser, 'void_reason' => ['type' => 'TEXT', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true], 'deleted_by' => $nullableUser,
            'delete_reason' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('document_no');
        $this->forge->addUniqueKey('generation_key');
        $this->forge->addKey(['student_id', 'due_on']);
        $this->forge->addKey(['state', 'due_on']);
        $this->forge->addKey(['deleted_at', 'id']);
        $this->forge->addForeignKey('student_id', 'students', 'id', 'RESTRICT', 'RESTRICT');
        foreach (['created_by', 'posted_by', 'voided_by', 'deleted_by'] as $field) {
            $this->forge->addForeignKey($field, 'users', 'id', 'RESTRICT', 'RESTRICT');
        }
        $this->forge->createTable('receivables', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'receivable_id' => $ref, 'description' => ['type' => 'VARCHAR', 'constraint' => 250],
            'method' => ['type' => 'VARCHAR', 'constraint' => 24], 'quantity' => ['type' => 'INT', 'unsigned' => true],
            'unit_price' => ['type' => 'BIGINT'], 'amount' => ['type' => 'BIGINT'],
            'calculation_snapshot' => ['type' => 'LONGTEXT'], 'created_at' => $dt,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('receivable_id');
        $this->forge->addForeignKey('receivable_id', 'receivables', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('receivable_lines', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'receivable_id' => $ref, 'delta' => ['type' => 'BIGINT'],
            'reason' => ['type' => 'TEXT'], 'adjustment_key' => ['type' => 'VARCHAR', 'constraint' => 150],
            'reverses_adjustment_id' => $nullableRef, 'created_at' => $dt, 'created_by' => $user,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('adjustment_key');
        $this->forge->addUniqueKey('reverses_adjustment_id');
        $this->forge->addKey(['receivable_id', 'created_at']);
        $this->forge->addForeignKey('receivable_id', 'receivables', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('receivable_adjustments', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'student_id' => $ref, 'receipt_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'kind' => ['type' => 'VARCHAR', 'constraint' => 24], 'amount' => ['type' => 'BIGINT'],
            'method' => ['type' => 'VARCHAR', 'constraint' => 24], 'occurred_at' => $dt,
            'parent_receipt_id' => $nullableRef, 'refund_type' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true],
            'reference' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'payer_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'reason' => ['type' => 'TEXT', 'null' => true], 'receipt_snapshot' => ['type' => 'LONGTEXT'],
            'request_key' => ['type' => 'CHAR', 'constraint' => 32], 'created_at' => $dt, 'created_by' => $user,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('receipt_no');
        $this->forge->addUniqueKey('request_key');
        $this->forge->addKey(['student_id', 'occurred_at']);
        $this->forge->addKey('parent_receipt_id');
        $this->forge->addKey(['method', 'occurred_at']);
        $this->forge->addForeignKey('student_id', 'students', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('cash_transactions', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'receipt_id' => $ref, 'receivable_id' => $ref,
            'amount_delta' => ['type' => 'BIGINT'], 'reverses_allocation_id' => $nullableRef,
            'allocation_key' => ['type' => 'VARCHAR', 'constraint' => 150], 'reason' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $dt, 'created_by' => $user,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('allocation_key');
        $this->forge->addUniqueKey('reverses_allocation_id');
        $this->forge->addKey('receivable_id');
        $this->forge->addKey('receipt_id');
        $this->forge->addForeignKey('receipt_id', 'cash_transactions', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('receivable_id', 'receivables', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('payment_allocations', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => $id, 'name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'direction' => ['type' => 'VARCHAR', 'constraint' => 8], 'active' => ['type' => 'BOOLEAN', 'default' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['name', 'direction']);
        $this->forge->createTable('cash_categories', true, ['ENGINE' => 'InnoDB']);
        $this->db->table('cash_categories')->insertBatch([
            ['name' => 'Thu khác', 'direction' => 'in'], ['name' => 'Chi vận hành', 'direction' => 'out'],
            ['name' => 'Lương và cộng tác', 'direction' => 'out'], ['name' => 'Cơ sở vật chất', 'direction' => 'out'],
        ]);

        $this->forge->addField([
            'id' => $id, 'category_id' => $ref, 'amount' => ['type' => 'BIGINT'],
            'direction' => ['type' => 'VARCHAR', 'constraint' => 8], 'occurred_at' => $dt,
            'method' => ['type' => 'VARCHAR', 'constraint' => 24], 'description' => ['type' => 'TEXT'],
            'reference' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'reverses_entry_id' => $nullableRef, 'created_at' => $dt, 'created_by' => $user,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('reverses_entry_id');
        $this->forge->addKey(['occurred_at', 'direction']);
        $this->forge->addForeignKey('category_id', 'cash_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('other_cash_entries', true, ['ENGINE' => 'InnoDB']);

        $this->db->table('document_sequences')->insertBatch([
            ['key' => 'PTT', 'next_value' => 1], ['key' => 'PT', 'next_value' => 1], ['key' => 'PC', 'next_value' => 1],
        ]);
    }

    public function down()
    {
        foreach (['other_cash_entries', 'cash_categories', 'payment_allocations', 'cash_transactions', 'receivable_adjustments', 'receivable_lines', 'receivables', 'operation_requests'] as $table) {
            $this->forge->dropTable($table, true);
        }
        $this->db->table('document_sequences')->whereIn('key', ['PTT', 'PT', 'PC'])->delete();
    }
}
