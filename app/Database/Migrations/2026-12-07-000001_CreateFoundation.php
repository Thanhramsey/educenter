<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFoundation extends Migration
{
    public function up()
    {
        $id = ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true];
        $user = ['type' => 'INT', 'unsigned' => true, 'null' => true];
        $dt = ['type' => 'DATETIME', 'null' => true];
        $this->forge->addField([
            'id' => $id, 'storage_key' => ['type' => 'VARCHAR', 'constraint' => 200],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'mime' => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_bytes' => ['type' => 'BIGINT', 'unsigned' => true],
            'sha256' => ['type' => 'CHAR', 'constraint' => 64],
            'visibility' => ['type' => 'VARCHAR', 'constraint' => 24],
            'uploaded_by' => $user, 'created_at' => $dt,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('storage_key');
        $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('files', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'address' => ['type' => 'TEXT', 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'contact' => ['type' => 'TEXT', 'null' => true],
            'brand_color' => ['type' => 'CHAR', 'constraint' => 7],
            'bank_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'bank_account' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'bank_holder' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'logo_file_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'receipt_template' => ['type' => 'TEXT'], 'defaults' => ['type' => 'TEXT'],
            'feature_flags' => ['type' => 'TEXT'], 'version' => ['type' => 'INT', 'default' => 1],
            'created_at' => $dt, 'updated_at' => $dt, 'created_by' => $user, 'updated_by' => $user,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('logo_file_id', 'files', 'id', 'RESTRICT', 'RESTRICT');
        foreach (['created_by', 'updated_by'] as $key) {
            $this->forge->addForeignKey($key, 'users', 'id', 'RESTRICT', 'RESTRICT');
        }
        $this->forge->createTable('center_settings', true, ['ENGINE' => 'InnoDB']);
        $this->db->table('center_settings')->insert([
            'id' => 1, 'name' => 'EduCenter', 'brand_color' => '#206bc4',
            'receipt_template' => json_encode(['footer' => '']),
            'defaults' => json_encode(['due_day' => 5, 'max_hold_days' => 90, 'makeup_days' => 30]),
            'feature_flags' => json_encode(['teachers' => true]),
            'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'display_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('staff_profiles', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'version' => ['type' => 'INT', 'default' => 1],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('user_security', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addColumn('users', [
            'deleted_by' => $user, 'delete_reason' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addField([
            'id' => $id, 'actor_id' => $user,
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'target_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'target_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'before_data' => ['type' => 'TEXT', 'null' => true],
            'after_data' => ['type' => 'TEXT', 'null' => true],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'request_id' => ['type' => 'VARCHAR', 'constraint' => 64], 'created_at' => $dt,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['target_type', 'target_id', 'created_at']);
        $this->forge->addKey(['actor_id', 'created_at']);
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('audit_logs', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs');
        $this->forge->dropColumn('users', ['deleted_by', 'delete_reason']);
        foreach (['user_security', 'staff_profiles', 'center_settings', 'files'] as $table) {
            $this->forge->dropTable($table);
        }
    }
}
