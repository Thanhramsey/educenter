<?php

namespace App\Services;

use App\Policies\TrainingAccess;
use DomainException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class StudentImportService
{
    public const HEADERS = ['ho_ten', 'ngay_sinh', 'truong_hoc', 'khoi_lop', 'ngay_bat_dau', 'ten_giam_ho', 'dien_thoai', 'quan_he', 'ma_goi', 'ma_ca'];

    public function template(): Spreadsheet
    {
        $book = new Spreadsheet(); $sheet = $book->getActiveSheet(); $sheet->setTitle('Hoc sinh');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sample = ['Học sinh mẫu (xóa dòng này)', '2015-01-20', 'Trường mẫu', '6', date('Y-m-d'), 'Giám hộ mẫu', '0900000001', 'Mẹ', '', ''];
        foreach ($sample as $i => $v) { $sheet->setCellValueExplicit([$i + 1, 2], $v, DataType::TYPE_STRING); }
        foreach (range('A', 'J') as $col) { $sheet->getColumnDimension($col)->setWidth(24); }
        $sheet->getStyle('A1:J1')->getFont()->setBold(true); $sheet->freezePane('A2');
        return $book;
    }

    public function preview(string $path, int $actor): array
    {
        (new TrainingAccess())->requireOwner($actor);
        if (! is_file($path) || filesize($path) > 2 * 1024 * 1024) { throw new DomainException('Chỉ nhận XLSX tối đa 2 MB, 200 học sinh / lần.'); }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) { throw new DomainException('Tệp không phải XLSX hợp lệ.'); }
        try {
            $bytes = 0;
            if ($zip->numFiles > 1000) { throw new DomainException('Tệp Excel quá phức tạp. Hãy dùng mẫu.'); }
            for ($i = 0; $i < $zip->numFiles; ++$i) { $stat = $zip->statIndex($i); $bytes += $stat['size']; }
            if ($bytes > 20 * 1024 * 1024) { throw new DomainException('Nội dung giải nén vượt 20 MB.'); }
        } finally { $zip->close(); }
        $reader = new Xlsx();
        try {
            $info = $reader->listWorksheetInfo($path);
            if (count($info) !== 1 || $info[0]['totalRows'] > 201 || $info[0]['totalColumns'] > 10) { throw new DomainException('Dùng một sheet, tối đa 200 học sinh và đúng 10 cột theo mẫu.'); }
            $reader->setReadEmptyCells(false);
            $book = $reader->load($path);
        } catch (DomainException $e) { throw $e; }
        catch (\Throwable) { throw new DomainException('Không đọc được Excel. Hãy dùng tệp XLSX không mã hóa theo mẫu.'); }
        try {
            $sheet = $book->getActiveSheet(); $rows = []; $seen = [];
            for ($n = 1; $n <= $sheet->getHighestDataRow(); ++$n) {
                $values = []; $errors = [];
                for ($col = 1; $col <= 10; ++$col) {
                    $cell = $sheet->getCell([$col, $n]); $value = $cell->getValue();
                    if ($cell->getDataType() === DataType::TYPE_FORMULA || is_array($value) || is_object($value)) { $errors[] = 'Không nhận công thức hoặc nội dung phức tạp.'; $value = ''; }
                    if (in_array($col, [2, 5], true) && is_numeric($value) && Date::isDateTime($cell)) { $value = Date::excelToDateTimeObject($value)->format('Y-m-d'); }
                    $values[] = trim((string) ($value ?? ''));
                }
                if ($n === 1) { if ($values !== self::HEADERS || $errors) { throw new DomainException('Tên và thứ tự cột phải đúng mẫu tải về.'); } continue; }
                if (implode('', $values) === '' && ! $errors) { continue; }
                $data = array_combine(self::HEADERS, $values);
                try { $input = $this->input($data); }
                catch (DomainException $e) { $errors[] = $e->getMessage(); $input = []; }
                $fingerprint = mb_strtolower($data['ho_ten']) . '|' . $data['ngay_sinh'];
                if (isset($seen[$fingerprint])) { $errors[] = 'Trùng họ tên / ngày sinh với dòng ' . $seen[$fingerprint] . '.'; }
                $seen[$fingerprint] = $n;
                $rows[] = ['line' => $n, 'data' => $data, 'errors' => $errors, 'input' => $input];
            }
            if (! $rows) { throw new DomainException('Tệp chưa có học sinh.'); }
        } finally { $book->disconnectWorksheets(); }
        $token = bin2hex(random_bytes(32));
        db_connect()->table('student_imports')->insert(['token' => $token, 'actor_id' => $actor, 'payload' => json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => gmdate('Y-m-d H:i:s')]);
        return ['token' => $token, 'rows' => $rows, 'completed_at' => null];
    }

    private function input(array $r): array
    {
        $input = ['full_name' => $r['ho_ten'], 'birth_date' => $r['ngay_sinh'], 'school_name' => $r['truong_hoc'], 'grade' => $r['khoi_lop'],
            'started_on' => $r['ngay_bat_dau'], 'status' => 'active', 'guardian_name' => $r['ten_giam_ho'], 'guardian_phone' => $r['dien_thoai'], 'relationship' => $r['quan_he']];
        $v = service('validation', null, false);
        if (! $v->setRules(['full_name' => 'required|max_length[150]', 'birth_date' => 'permit_empty|valid_date[Y-m-d]', 'started_on' => 'required|valid_date[Y-m-d]',
            'school_name' => 'permit_empty|max_length[200]', 'grade' => 'permit_empty|max_length[30]', 'guardian_name' => 'permit_empty|max_length[150]', 'relationship' => 'permit_empty|max_length[50]'])->run($input)) { throw new DomainException('Kiểm tra họ tên, ngày YYYY-MM-DD và độ dài các trường.'); }
        if ($r['ngay_sinh'] !== '' && ($r['ngay_sinh'] > date('Y-m-d') || $r['ngay_sinh'] > $r['ngay_bat_dau'])) { throw new DomainException('Ngày sinh không hợp lệ.'); }
        if ($r['ten_giam_ho'] !== '' || $r['dien_thoai'] !== '') {
            $phone = preg_replace('/[\s().-]+/', '', $r['dien_thoai']);
            if ($r['ten_giam_ho'] === '' || ! preg_match('/^\+?[0-9]{8,15}$/D', $phone) || $r['quan_he'] === '') { throw new DomainException('Giám hộ cần đủ tên, điện thoại dạng chữ giữ số 0 đầu và quan hệ.'); }
        }
        $query = db_connect()->table('students')->where('full_name', $r['ho_ten'])->where('birth_date', $r['ngay_sinh'] ?: null);
        if ($query->countAllResults()) { throw new DomainException('Đã có học sinh trùng tên / ngày sinh (kể cả đã xóa). Kiểm tra hồ sơ để tránh nhập trùng.'); }
        $input['class_ids'] = [];
        if ($r['ma_ca'] !== '') {
            $codes = array_values(array_unique(array_map('trim', explode(',', $r['ma_ca']))));
            if (count($codes) > 30) { throw new DomainException('Tối đa 30 ca.'); }
            foreach ($codes as $code) {
                $c = db_connect()->table('classes')->where(['code' => $code, 'status' => 'active', 'deleted_at' => null])->get()->getRowArray();
                if (! $c || $r['ngay_bat_dau'] < $c['starts_on'] || ($c['ends_on'] && $r['ngay_bat_dau'] > $c['ends_on'])) { throw new DomainException('Mã ca không tồn tại / không hoạt động vào ngày bắt đầu: ' . mb_substr($code, 0, 30)); }
                $input['class_ids'][] = (int) $c['id'];
            }
        }
        if ($r['ma_goi'] !== '') {
            $p = db_connect()->table('course_packages')->where(['code' => $r['ma_goi'], 'deleted_at' => null])->get()->getRowArray();
            if (! $p) { throw new DomainException('Mã gói không tồn tại hoặc đã xóa.'); }
            $input['course_package_id'] = (string) $p['id'];
        }
        return $input;
    }

    public function get(string $token, int $actor): array
    {
        (new TrainingAccess())->requireOwner($actor);
        $batch = db_connect()->table('student_imports')->where(['token' => $token, 'actor_id' => $actor])->get()->getRowArray();
        if (! $batch || $batch['created_at'] < gmdate('Y-m-d H:i:s', time() - 3600)) { throw new DomainException('Bản xem trước đã hết hạn sau 60 phút hoặc không thuộc tài khoản này. Hãy tải lại tệp.'); }
        return $batch + ['rows' => json_decode($batch['payload'], true, 512, JSON_THROW_ON_ERROR)];
    }

    public function confirm(string $token, bool $approve, string $reason, int $actor): int
    {
        return (new PackageService())->transaction($actor, function () use ($token, $approve, $reason, $actor) {
            $batch = $this->get($token, $actor);
            if ($batch['completed_at']) { return count($batch['rows']); }
            foreach ($batch['rows'] as $row) { if ($row['errors']) { throw new DomainException('Tệp còn lỗi. Sửa tệp và tải lại; không nhập một phần.'); } }
            foreach ($batch['rows'] as $row) {
                try {
                    $input = $this->input($row['data']);
                    if (! empty($input['course_package_id'])) {
                        if (! $approve) { throw new DomainException('Cần xác nhận cho phép sử dụng gói.'); }
                        $input += ['approve_activation' => '1', 'activation_reason' => PackageService::reason($reason), 'request_key' => bin2hex(random_bytes(16))];
                    }
                    (new TrainingService())->create('students', $input, $actor);
                } catch (DomainException $e) { throw new DomainException('Dòng ' . $row['line'] . ': ' . $e->getMessage() . ' Chưa nhập học sinh nào.'); }
            }
            db_connect()->table('student_imports')->where('id', $batch['id'])->update(['completed_at' => gmdate('Y-m-d H:i:s')]);
            (new AuditService())->record($actor, 'students.imported', 'student_imports', (int) $batch['id'], null, ['count' => count($batch['rows'])]);
            return count($batch['rows']);
        });
    }
}
