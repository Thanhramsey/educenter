<?php
namespace App\Models;
class GuardianModel extends TrainingModel
{
    protected $table = 'guardians';
    protected $allowedFields = ['full_name', 'phone', 'notes', 'user_id', 'version', 'created_by', 'updated_by', 'deleted_at', 'deleted_by', 'delete_reason'];
}
