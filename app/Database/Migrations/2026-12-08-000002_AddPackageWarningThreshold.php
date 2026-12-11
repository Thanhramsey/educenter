<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPackageWarningThreshold extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE course_packages ADD warning_from_session INT UNSIGNED NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE student_packages ADD warning_from_session INT UNSIGNED NOT NULL DEFAULT 0');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE student_packages DROP warning_from_session');
        $this->db->query('ALTER TABLE course_packages DROP warning_from_session');
    }
}
