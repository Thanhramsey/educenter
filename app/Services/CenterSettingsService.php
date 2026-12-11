<?php

namespace App\Services;

use App\Models\CenterSettingModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

class CenterSettingsService
{
    public function get(): array
    {
        $row = (new CenterSettingModel())->find(1);
        foreach (['receipt_template', 'defaults', 'feature_flags'] as $key) {
            $row[$key] = json_decode($row[$key], true, 512, JSON_THROW_ON_ERROR);
        }
        return $row;
    }

    public function save(array $input, int $actor, ?UploadedFile $logo = null, ?UploadedFile $qr = null): void
    {
        $rules = [
            'name' => 'required|max_length[200]', 'address' => 'permit_empty|max_length[1000]',
            'phone' => 'permit_empty|max_length[20]|regex_match[/^[0-9+(). -]+$/]',
            'contact' => 'permit_empty|max_length[1000]', 'brand_color' => 'required|regex_match[/^#[0-9a-fA-F]{6}$/]',
            'bank_code' => 'permit_empty|alpha_numeric|max_length[20]',
            'bank_account' => 'permit_empty|numeric|max_length[40]', 'bank_holder' => 'permit_empty|max_length[150]',
            'receipt_footer' => 'permit_empty|max_length[1000]',
            'due_day' => 'required|is_natural_no_zero|less_than_equal_to[31]',
            'max_hold_days' => 'required|is_natural|less_than_equal_to[365]',
            'makeup_days' => 'required|is_natural|less_than_equal_to[365]',
            'version' => 'required|is_natural_no_zero',
        ];
        $validation = service('validation', null, false);
        foreach (array_keys($rules) as $field) {
            if (isset($input[$field]) && ! is_string($input[$field]) && ! is_int($input[$field])) {
                throw new DomainException('Dữ liệu cấu hình không hợp lệ.');
            }
        }
        $validation->setRules($rules);
        if (! $validation->run($input)) {
            throw new DomainException('Thông tin chưa hợp lệ. Kiểm tra tên, màu sắc, số tài khoản và các ngày cấu hình.');
        }
        $file = null;
        $path = null;
        if ($logo && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $logo->isValid() || $logo->getSize() > 2 * 1024 * 1024 || ! in_array($logo->getMimeType(), ['image/jpeg', 'image/png'], true)) {
                throw new DomainException('Logo phải là JPEG/PNG hợp lệ, tối đa 2 MB.');
            }
            $size = getimagesize($logo->getTempName());
            if (! $size || $size[0] > 3000 || $size[1] > 3000) {
                throw new DomainException('Logo không được vượt quá 3000 × 3000 pixel.');
            }
            $image = imagecreatefromstring(file_get_contents($logo->getTempName()));
            if (! $image) {
                throw new DomainException('Không đọc được ảnh logo.');
            }
            $key = bin2hex(random_bytes(20)) . '.png';
            $dir = WRITEPATH . 'uploads/branding/';
            if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
                throw new \RuntimeException('Không tạo được thư mục ảnh.');
            }
            $path = $dir . $key;
            imagesavealpha($image, true);
            $written = imagepng($image, $path);
            imagedestroy($image);
            if (! $written) {
                throw new \RuntimeException('Không lưu được logo.');
            }
            $file = ['storage_key' => 'branding/' . $key, 'original_name' => mb_substr($logo->getClientName(), 0, 200),
                'mime' => 'image/png', 'size_bytes' => filesize($path), 'sha256' => hash_file('sha256', $path),
                'visibility' => 'public_brand', 'uploaded_by' => $actor, 'created_at' => gmdate('Y-m-d H:i:s')];
        }
        $db = db_connect();
        $db->transException(true)->transBegin();
        $qrPath = null;
        try {
            $before = $db->query('SELECT * FROM center_settings WHERE id = 1 FOR UPDATE')->getRowArray();
            if ((int) $before['version'] !== (int) $input['version']) {
                throw new DomainException('Cấu hình đã được cập nhật ở phiên khác. Vui lòng tải lại trang.');
            }
            $data = array_intersect_key($input, array_flip(['name', 'address', 'phone', 'contact', 'brand_color', 'bank_code', 'bank_account', 'bank_holder']));
            $template = json_decode($before['receipt_template'], true, 512, JSON_THROW_ON_ERROR);
            $template['footer'] = $input['receipt_footer'] ?? '';
            if (($input['remove_payment_qr'] ?? '') === '1') unset($template['qr_file_id']);
            if ($qr && $qr->getError() !== UPLOAD_ERR_NO_FILE) {
                if (!$qr->isValid() || $qr->getSize()>2*1024*1024 || !in_array($qr->getMimeType(),['image/png','image/jpeg'],true)) throw new DomainException('Ảnh QR phải là PNG/JPEG, tối đa 2 MB.');
                $size=getimagesize($qr->getTempName());
                if (!$size || $size[0]>3000 || $size[1]>3000) throw new DomainException('Ảnh QR tối đa 3000 × 3000 pixel.');
                $image=imagecreatefromstring(file_get_contents($qr->getTempName()));
                if (!$image) throw new DomainException('Không đọc được ảnh QR.');
                $dir=WRITEPATH.'uploads/branding/';
                if(!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir)) throw new \RuntimeException('Không tạo được thư mục ảnh.');
                $key=bin2hex(random_bytes(20)).'.png'; $qrPath=$dir.$key;
                imagesavealpha($image,true); $written=imagepng($image,$qrPath); imagedestroy($image);
                if(!$written) throw new \RuntimeException('Không lưu được ảnh QR.');
                $db->table('files')->insert(['storage_key'=>'branding/'.$key,'original_name'=>mb_substr($qr->getClientName(),0,200),'mime'=>'image/png','size_bytes'=>filesize($qrPath),'sha256'=>hash_file('sha256',$qrPath),'visibility'=>'private','uploaded_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')]);
                $template['qr_file_id']=(int)$db->insertID();
            }
            $data['receipt_template'] = json_encode($template, JSON_UNESCAPED_UNICODE);
            $data['defaults'] = json_encode(['due_day' => (int) $input['due_day'], 'max_hold_days' => (int) $input['max_hold_days'], 'makeup_days' => (int) $input['makeup_days']]);
            $data['version'] = (int) $before['version'] + 1;
            $data['updated_by'] = $actor;
            $data['updated_at'] = gmdate('Y-m-d H:i:s');
            if ($file) {
                $db->table('files')->insert($file);
                $data['logo_file_id'] = $db->insertID();
            }
            (new CenterSettingModel())->update(1, $data);
            (new AuditService())->record($actor, 'settings.updated', 'center_settings', 1,
                ['name' => $before['name'], 'version' => $before['version']], ['name' => $data['name'], 'version' => $data['version'], 'changed_fields' => array_keys($data)]);
            if (! $db->transStatus()) {
                throw new \RuntimeException('Không thể lưu cấu hình.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $db->resetTransStatus();
            if ($qrPath && is_file($qrPath)) unlink($qrPath);
            if ($path && is_file($path)) {
                unlink($path);
            }
            throw $e;
        }
    }
}
