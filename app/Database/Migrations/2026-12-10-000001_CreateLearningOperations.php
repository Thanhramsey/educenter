<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreateLearningOperations extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE student_packages ADD state VARCHAR(24) NOT NULL DEFAULT 'active', ADD closed_on DATE NULL, ADD renewed_from_id BIGINT UNSIGNED NULL, ADD version INT UNSIGNED NOT NULL DEFAULT 1");
        $this->db->query("CREATE TABLE student_holds (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,student_id BIGINT UNSIGNED NOT NULL,starts_on DATE NOT NULL,ends_on DATE NOT NULL,reason TEXT NOT NULL,cancelled_at DATETIME NULL,created_at DATETIME NOT NULL,created_by INT UNSIGNED NOT NULL,FOREIGN KEY(student_id) REFERENCES students(id),FOREIGN KEY(created_by) REFERENCES users(id),INDEX(student_id,starts_on,ends_on)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE center_holidays (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,class_id BIGINT UNSIGNED NULL,starts_on DATE NOT NULL,ends_on DATE NOT NULL,name VARCHAR(150) NOT NULL,reason TEXT NOT NULL,deleted_at DATETIME NULL,deleted_by INT UNSIGNED NULL,created_at DATETIME NOT NULL,created_by INT UNSIGNED NOT NULL,FOREIGN KEY(class_id) REFERENCES classes(id),FOREIGN KEY(created_by) REFERENCES users(id),FOREIGN KEY(deleted_by) REFERENCES users(id),INDEX(starts_on,ends_on)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE makeup_bookings (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,original_attendance_id BIGINT UNSIGNED NOT NULL,active_source_id BIGINT UNSIGNED NULL UNIQUE,student_id BIGINT UNSIGNED NOT NULL,student_package_id BIGINT UNSIGNED NOT NULL,target_session_id BIGINT UNSIGNED NOT NULL,state VARCHAR(24) NOT NULL DEFAULT 'scheduled',reason TEXT NOT NULL,created_at DATETIME NOT NULL,created_by INT UNSIGNED NOT NULL,cancelled_at DATETIME NULL,FOREIGN KEY(original_attendance_id) REFERENCES attendance_records(id),FOREIGN KEY(active_source_id) REFERENCES attendance_records(id),FOREIGN KEY(student_id) REFERENCES students(id),FOREIGN KEY(student_package_id) REFERENCES student_packages(id),FOREIGN KEY(target_session_id) REFERENCES teaching_sessions(id),FOREIGN KEY(created_by) REFERENCES users(id),INDEX(target_session_id,student_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query('ALTER TABLE attendance_records ADD makeup_booking_id BIGINT UNSIGNED NULL UNIQUE, ADD CONSTRAINT fk_attendance_makeup FOREIGN KEY(makeup_booking_id) REFERENCES makeup_bookings(id)');
    }
    public function down()
    {
        $this->db->query('ALTER TABLE attendance_records DROP FOREIGN KEY fk_attendance_makeup, DROP COLUMN makeup_booking_id');
        foreach(['makeup_bookings','center_holidays','student_holds'] as $table)$this->forge->dropTable($table,true);
        $this->db->query('ALTER TABLE student_packages DROP COLUMN state,DROP COLUMN closed_on,DROP COLUMN renewed_from_id,DROP COLUMN version');
    }
}
