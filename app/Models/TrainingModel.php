<?php

namespace App\Models;

abstract class TrainingModel extends \CodeIgniter\Model
{
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected function setDate(?int $userDate = null) { return gmdate('Y-m-d H:i:s', $userDate ?? time()); }
}
