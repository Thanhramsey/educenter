<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class LinkTempoHistoryAttendance extends Migration
{
    public function up() { $this->forge->addColumn('tempo_attendance_history',['attendance_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true]]); $this->db->query('ALTER TABLE tempo_attendance_history ADD UNIQUE KEY uq_tempo_attendance (attendance_id), ADD CONSTRAINT fk_tempo_attendance FOREIGN KEY (attendance_id) REFERENCES attendance_records(id)'); }
    public function down() { $this->db->query('ALTER TABLE tempo_attendance_history DROP FOREIGN KEY fk_tempo_attendance'); $this->forge->dropColumn('tempo_attendance_history','attendance_id'); }
}
