<?php

namespace App\Models;

use CodeIgniter\Model;

class CenterSettingModel extends Model
{
    protected $table = 'center_settings';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'address', 'phone', 'contact', 'brand_color', 'bank_code', 'bank_account', 'bank_holder', 'logo_file_id', 'receipt_template', 'defaults', 'feature_flags', 'version', 'updated_at', 'updated_by'];
}
