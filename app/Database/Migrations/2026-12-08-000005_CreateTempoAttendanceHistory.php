<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTempoAttendanceHistory extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'=>['type'=>'BIGINT','unsigned'=>true,'auto_increment'=>true],
            'source_id'=>['type'=>'VARCHAR','constraint'=>200],
            'student_id'=>['type'=>'BIGINT','unsigned'=>true],
            'class_id'=>['type'=>'BIGINT','unsigned'=>true],
            'session_date'=>['type'=>'DATE'],
            'status'=>['type'=>'VARCHAR','constraint'=>24],
            'class_name'=>['type'=>'VARCHAR','constraint'=>250],
            'note'=>['type'=>'TEXT'],
            'source_payload'=>['type'=>'LONGTEXT'],
            'source_hash'=>['type'=>'CHAR','constraint'=>64],
            'imported_at'=>['type'=>'DATETIME'],
            'imported_by'=>['type'=>'INT','unsigned'=>true],
        ]);
        $this->forge->addKey('id',true);
        $this->forge->addUniqueKey('source_id');
        $this->forge->addKey(['student_id','session_date']);
        $this->forge->addForeignKey('student_id','students','id','RESTRICT','RESTRICT');
        $this->forge->addForeignKey('class_id','classes','id','RESTRICT','RESTRICT');
        $this->forge->addForeignKey('imported_by','users','id','RESTRICT','RESTRICT');
        $this->forge->createTable('tempo_attendance_history',true,['ENGINE'=>'InnoDB']);
    }
    public function down() { $this->forge->dropTable('tempo_attendance_history',true); }
}
