<?php

namespace App\Services;

use DomainException;

class QuickScheduleService
{
    public const DAYS = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật'];

    public static function name(string $subject, int $weekday, string $start, string $end): string
    {
        return ($subject !== '' ? $subject . ' · ' : '') . self::DAYS[$weekday] . ' · ' . $start . '–' . $end;
    }

    public function create(array $input, int $actor): array
    {
        return (new PackageService())->transaction($actor, function () use ($input, $actor) {
            $key = $input['request_key'] ?? null;
            if (! is_string($key) || ! preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new DomainException('Phiên tạo ca chưa hợp lệ. Hãy mở lại biểu mẫu.'); }
            $slots = $input['slots'] ?? null;
            if (! is_array($slots) || ! $slots || count($slots) > 100) { throw new DomainException('Tạo từ 1 đến 100 ca mỗi lần.'); }
            $common = [];
            foreach (['subject_name', 'teacher_id', 'capacity', 'learning_mode', 'starts_on', 'ends_on'] as $field) {
                $value = $input[$field] ?? '';
                if (! is_string($value) && ! is_int($value)) { throw new DomainException('Thông tin ca không hợp lệ.'); }
                $common[$field] = trim((string) $value);
            }
            $common['learning_mode'] = $common['learning_mode'] ?: 'group';
            $common['status'] = 'active'; $seen = []; $rows = [];
            foreach (array_values($slots) as $i => $s) {
                if (! is_array($s)) { throw new DomainException('Dòng ca không hợp lệ.'); }
                $weekday = PackageService::integer($s['weekday'] ?? null, 1, 7);
                $start = $s['starts_time'] ?? null; $end = $s['ends_time'] ?? null;
                if (! is_string($start) || ! is_string($end) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $start)
                    || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $end) || $start >= $end) { throw new DomainException('Ca số ' . ($i + 1) . ': giờ kết thúc phải sau giờ bắt đầu trong ngày.'); }
                $slotKey = $weekday . '|' . $start . '|' . $end;
                if (isset($seen[$slotKey])) { throw new DomainException('Ca số ' . ($i + 1) . ' bị trùng thứ và giờ với dòng khác.'); }
                $seen[$slotKey] = true;
                $name = $s['name'] ?? '';
                if (! is_string($name) || mb_strlen($name) > 150) { throw new DomainException('Tên ca tối đa 150 ký tự.'); }
                $rows[] = ['name' => trim($name) ?: self::name($common['subject_name'], $weekday, $start, $end),
                    'weekdays' => [$weekday], 'starts_time' => $start, 'ends_time' => $end];
            }
            $hash = hash('sha256', json_encode([$common, $rows], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $db = db_connect(); $old = $db->table('schedule_batches')->where('request_key', $key)->get()->getRowArray();
            if ($old) {
                if ((int) $old['actor_id'] !== $actor || ! hash_equals($old['payload_hash'], $hash)) { throw new DomainException('Phiên tạo này đã dùng với nội dung khác. Hãy mở biểu mẫu mới.'); }
                return json_decode($old['class_ids'], true, 512, JSON_THROW_ON_ERROR);
            }
            $ids = [];
            foreach ($rows as $i => $s) {
                try { $ids[] = (new TrainingService())->create('classes', $s + $common, $actor)['id']; }
                catch (DomainException $e) { throw new DomainException('Ca số ' . ($i + 1) . ': ' . $e->getMessage() . ' Chưa tạo ca nào trong lượt này.'); }
            }
            $db->table('schedule_batches')->insert(['request_key' => $key, 'payload_hash' => $hash, 'class_ids' => json_encode($ids, JSON_THROW_ON_ERROR), 'actor_id' => $actor, 'created_at' => gmdate('Y-m-d H:i:s')]);
            (new AuditService())->record($actor, 'classes.batch_created', 'schedule_batches', (int) $db->insertID(), null, ['class_ids' => $ids]);
            return $ids;
        });
    }
}
