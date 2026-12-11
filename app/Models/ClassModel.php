<?php
namespace App\Models;
class ClassModel extends TrainingModel
{
    protected $table = 'classes';
    protected $allowedFields = ['code', 'name', 'subject_name', 'learning_mode', 'starts_on', 'ends_on', 'expected_sessions', 'capacity', 'status', 'notes', 'version', 'created_by', 'updated_by', 'deleted_at', 'deleted_by', 'delete_reason'];
}
