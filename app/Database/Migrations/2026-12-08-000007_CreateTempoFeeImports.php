<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreateTempoFeeImports extends Migration
{
    public function up()
    {
        $this->forge->addField(['id'=>['type'=>'BIGINT','unsigned'=>true,'auto_increment'=>true],
            'source_key'=>['type'=>'VARCHAR','constraint'=>200],'row_hash'=>['type'=>'CHAR','constraint'=>64],
            'source_payload'=>['type'=>'LONGTEXT'],'student_package_id'=>['type'=>'BIGINT','unsigned'=>true],
            'receivable_id'=>['type'=>'BIGINT','unsigned'=>true],'receipt_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME'],'created_by'=>['type'=>'INT','unsigned'=>true]]);
        $this->forge->addKey('id',true);$this->forge->addUniqueKey('source_key');
        foreach(['student_package_id'=>'student_packages','receivable_id'=>'receivables','receipt_id'=>'cash_transactions','created_by'=>'users'] as $field=>$table)$this->forge->addForeignKey($field,$table,'id','RESTRICT','RESTRICT');
        $this->forge->createTable('tempo_fee_imports',true,['ENGINE'=>'InnoDB']);
    }
    public function down(){ $this->forge->dropTable('tempo_fee_imports',true); }
}
