<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddReminderContentVersion extends Migration {
 public function up(){$this->db->query('ALTER TABLE fee_reminders ADD content_version INT NOT NULL DEFAULT 1');}
 public function down(){$this->forge->dropColumn('fee_reminders','content_version');}
}
