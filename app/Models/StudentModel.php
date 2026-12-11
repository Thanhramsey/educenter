<?php
namespace App\Models;
class StudentModel extends TrainingModel
{
    protected $table = 'students';
    protected $allowedFields = ['code', 'full_name', 'birth_date', 'school_name', 'grade', 'started_on', 'status', 'notes', 'version', 'created_by', 'updated_by', 'deleted_at', 'deleted_by', 'delete_reason'];
}
