<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSessionPackages extends Migration
{
    public function up()
    {
        $sql = [
            "CREATE TABLE course_packages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE,
                name VARCHAR(150) NOT NULL, price BIGINT NOT NULL, total_sessions INT NOT NULL,
                excused_allowance INT NOT NULL, unexcused_allowance INT NOT NULL,
                created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
                updated_by INT UNSIGNED NOT NULL, version INT NOT NULL DEFAULT 1,
                deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL, delete_reason TEXT NULL,
                FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(updated_by) REFERENCES users(id),
                FOREIGN KEY(deleted_by) REFERENCES users(id), INDEX(deleted_at,id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE student_packages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id BIGINT UNSIGNED NOT NULL,
                course_package_id BIGINT UNSIGNED NOT NULL, name VARCHAR(150) NOT NULL, price BIGINT NOT NULL,
                total_sessions INT NOT NULL, excused_allowance INT NOT NULL, unexcused_allowance INT NOT NULL,
                starts_on DATE NOT NULL, activation_reason VARCHAR(1000) NOT NULL,
                request_key CHAR(32) NOT NULL UNIQUE, created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
                FOREIGN KEY(student_id) REFERENCES students(id), FOREIGN KEY(course_package_id) REFERENCES course_packages(id),
                FOREIGN KEY(created_by) REFERENCES users(id), INDEX(student_id,starts_on)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE class_schedules (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, class_id BIGINT UNSIGNED NOT NULL,
                weekday TINYINT NOT NULL, starts_time TIME NOT NULL, ends_time TIME NOT NULL,
                effective_from DATE NOT NULL, effective_to DATE NULL,
                created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
                FOREIGN KEY(class_id) REFERENCES classes(id), FOREIGN KEY(created_by) REFERENCES users(id),
                INDEX(class_id,effective_from,effective_to)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE teaching_sessions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, class_id BIGINT UNSIGNED NOT NULL,
                session_date DATE NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'scheduled', version INT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
                cancel_reason VARCHAR(1000) NULL, cancelled_by INT UNSIGNED NULL,
                UNIQUE(class_id,session_date), FOREIGN KEY(class_id) REFERENCES classes(id),
                FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(cancelled_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE attendance_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, session_id BIGINT UNSIGNED NOT NULL,
                student_id BIGINT UNSIGNED NOT NULL, student_package_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(20) NOT NULL, charged INT NOT NULL DEFAULT 0, version INT NOT NULL DEFAULT 1,
                updated_at DATETIME NOT NULL, updated_by INT UNSIGNED NOT NULL, reason VARCHAR(1000) NULL,
                UNIQUE(session_id,student_id), FOREIGN KEY(session_id) REFERENCES teaching_sessions(id),
                FOREIGN KEY(student_id) REFERENCES students(id), FOREIGN KEY(student_package_id) REFERENCES student_packages(id),
                FOREIGN KEY(updated_by) REFERENCES users(id), INDEX(student_package_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE package_entries (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_package_id BIGINT UNSIGNED NOT NULL,
                attendance_id BIGINT UNSIGNED NOT NULL, delta INT NOT NULL, reason VARCHAR(1000) NOT NULL,
                created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
                FOREIGN KEY(student_package_id) REFERENCES student_packages(id),
                FOREIGN KEY(attendance_id) REFERENCES attendance_records(id), FOREIGN KEY(created_by) REFERENCES users(id),
                INDEX(student_package_id,id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE student_imports (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, token CHAR(64) NOT NULL UNIQUE,
                actor_id INT UNSIGNED NOT NULL, payload MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL,
                completed_at DATETIME NULL, FOREIGN KEY(actor_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($sql as $statement) { $this->db->query($statement); }
        $this->db->table('document_sequences')->insert(['key' => 'KH', 'next_value' => 1]);
    }

    public function down()
    {
        foreach (['student_imports', 'package_entries', 'attendance_records', 'teaching_sessions', 'class_schedules', 'student_packages', 'course_packages'] as $table) {
            $this->forge->dropTable($table, true);
        }
        $this->db->table('document_sequences')->where('key', 'KH')->delete();
    }
}
