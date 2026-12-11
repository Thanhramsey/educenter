<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LinkReceivablesToStudentPackages extends Migration
{
    public function up()
    {
        $this->forge->addColumn('receivable_lines', [
            'student_package_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'receivable_id'],
        ]);
        $this->db->query('ALTER TABLE receivable_lines ADD INDEX idx_receivable_lines_student_package (student_package_id), ADD CONSTRAINT fk_receivable_lines_student_package FOREIGN KEY (student_package_id) REFERENCES student_packages(id) ON DELETE RESTRICT ON UPDATE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE receivable_lines DROP FOREIGN KEY fk_receivable_lines_student_package');
        $this->forge->dropColumn('receivable_lines', 'student_package_id');
    }
}
