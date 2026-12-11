<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTrainingDirectory extends Migration
{
    private function id(): array { return ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true]; }
    private function ref(bool $nullable = false): array { return ['type' => 'BIGINT', 'unsigned' => true, 'null' => $nullable]; }
    private function text(int $length, bool $nullable = false): array { return ['type' => 'VARCHAR', 'constraint' => $length, 'null' => $nullable]; }
    private function meta(): array
    {
        return [
            'created_at' => ['type' => 'DATETIME'], 'updated_at' => ['type' => 'DATETIME'],
            'created_by' => ['type' => 'INT', 'unsigned' => true], 'updated_by' => ['type' => 'INT', 'unsigned' => true],
            'version' => ['type' => 'INT', 'default' => 1],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'delete_reason' => ['type' => 'TEXT', 'null' => true],
        ];
    }
    private function master(string $table, array $fields): void
    {
        $this->forge->addField(['id' => $this->id()] + $fields + $this->meta());
        $this->forge->addKey('id', true);
        $this->forge->addKey(['deleted_at', 'id']);
        foreach (['created_by', 'updated_by', 'deleted_by'] as $field) {
            $this->forge->addForeignKey($field, 'users', 'id', 'RESTRICT', 'RESTRICT');
        }
    }
    public function up()
    {
        $this->forge->addField(['key' => $this->text(50), 'next_value' => ['type' => 'BIGINT', 'unsigned' => true]]);
        $this->forge->addKey('key', true);
        $this->forge->createTable('document_sequences', true, ['ENGINE' => 'InnoDB']);
        $this->db->table('document_sequences')->insertBatch([['key' => 'HS', 'next_value' => 1], ['key' => 'LH', 'next_value' => 1]]);
        $this->master('students', [
            'code' => $this->text(30), 'full_name' => $this->text(150),
            'birth_date' => ['type' => 'DATE', 'null' => true], 'school_name' => $this->text(200, true), 'grade' => $this->text(30, true),
            'started_on' => ['type' => 'DATE'], 'status' => $this->text(24), 'notes' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['status', 'started_on']);
        $this->forge->addKey('full_name');
        $this->forge->createTable('students', true, ['ENGINE' => 'InnoDB']);
        $this->master('guardians', [
            'full_name' => $this->text(150), 'phone' => $this->text(20), 'notes' => ['type' => 'TEXT', 'null' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addKey('phone');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('guardians', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addField([
            'id' => $this->id(), 'student_id' => $this->ref(), 'guardian_id' => $this->ref(),
            'relationship' => $this->text(50), 'is_primary' => ['type' => 'TINYINT', 'default' => 0],
            'linked_at' => ['type' => 'DATETIME'], 'revoked_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['student_id', 'guardian_id']);
        $this->forge->addForeignKey('student_id', 'students', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('guardian_id', 'guardians', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('student_guardians', true, ['ENGINE' => 'InnoDB']);
        $this->master('classes', [
            'code' => $this->text(30), 'name' => $this->text(150), 'subject_name' => $this->text(100),
            'learning_mode' => $this->text(24), 'starts_on' => ['type' => 'DATE'], 'ends_on' => ['type' => 'DATE', 'null' => true],
            'expected_sessions' => ['type' => 'INT', 'null' => true], 'capacity' => ['type' => 'INT', 'null' => true],
            'status' => $this->text(24), 'notes' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['status', 'starts_on']);
        $this->forge->createTable('classes', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addField([
            'id' => $this->id(), 'class_id' => $this->ref(), 'user_id' => ['type' => 'INT', 'unsigned' => true],
            'starts_on' => ['type' => 'DATE'], 'ends_on' => ['type' => 'DATE', 'null' => true],
            'is_primary' => ['type' => 'TINYINT', 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['class_id', 'user_id', 'starts_on']);
        $this->forge->addForeignKey('class_id', 'classes', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('class_teachers', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addField([
            'id' => $this->id(), 'student_id' => $this->ref(), 'class_id' => $this->ref(),
            'starts_on' => ['type' => 'DATE'], 'ends_on' => ['type' => 'DATE', 'null' => true], 'status' => $this->text(24),
            'previous_enrollment_id' => $this->ref(true), 'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'], 'updated_at' => ['type' => 'DATETIME'],
            'created_by' => ['type' => 'INT', 'unsigned' => true], 'updated_by' => ['type' => 'INT', 'unsigned' => true],
            'version' => ['type' => 'INT', 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['student_id', 'class_id', 'starts_on']);
        $this->forge->addKey(['class_id', 'status']);
        foreach (['student_id' => 'students', 'class_id' => 'classes', 'previous_enrollment_id' => 'enrollments', 'created_by' => 'users', 'updated_by' => 'users'] as $field => $table) {
            $this->forge->addForeignKey($field, $table, 'id', 'RESTRICT', 'RESTRICT');
        }
        $this->forge->createTable('enrollments', true, ['ENGINE' => 'InnoDB']);
    }
    public function down()
    {
        foreach (['enrollments', 'class_teachers', 'classes', 'student_guardians', 'guardians', 'students', 'document_sequences'] as $table) {
            $this->forge->dropTable($table);
        }
    }
}
