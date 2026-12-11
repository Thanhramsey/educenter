<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateScheduleBatches extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE schedule_batches (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_key CHAR(32) NOT NULL UNIQUE,
            payload_hash CHAR(64) NOT NULL, class_ids TEXT NOT NULL,
            actor_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
            FOREIGN KEY(actor_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down() { $this->forge->dropTable('schedule_batches', true); }
}
