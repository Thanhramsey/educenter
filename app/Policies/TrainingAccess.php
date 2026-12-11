<?php

namespace App\Policies;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class TrainingAccess
{
    public function owner(int $actor): bool
    {
        $user = (new UserModel())->find($actor);
        return $user && $user->active && ! $user->isBanned() && $user->inGroup('owner');
    }
    public function requireOwner(int $actor): void
    {
        if (! $this->owner($actor)) { throw new \DomainException('Bạn không có quyền thay đổi dữ liệu đào tạo.'); }
    }
    public function classQuery(int $actor): BaseBuilder
    {
        $q = db_connect()->table('classes c')->where('c.deleted_at', null);
        if (! $this->owner($actor)) {
            $user = (new UserModel())->find($actor);
            if (! $user || ! $user->active || $user->isBanned() || ! $user->inGroup('teacher')) { return $q->where('c.id', 0); }
            $today = date('Y-m-d');
            $assigned = db_connect()->table('class_teachers')->select('class_id')->where('user_id', $actor)
                ->where('starts_on <=', $today)->groupStart()->where('ends_on', null)->orWhere('ends_on >', $today)->groupEnd();
            $q->whereIn('c.id', $assigned);
        }
        return $q;
    }
    public function studentQuery(int $actor): BaseBuilder
    {
        $q = db_connect()->table('students s')->where('s.deleted_at', null);
        if (! $this->owner($actor)) {
            $classes = $this->classQuery($actor)->select('c.id');
            $today = date('Y-m-d');
            $enrolled = db_connect()->table('enrollments')->select('student_id')->whereIn('class_id', $classes)
                ->where('status', 'active')->where('starts_on <=', $today)
                ->groupStart()->where('ends_on', null)->orWhere('ends_on >', $today)->groupEnd();
            $q->whereIn('s.id', $enrolled);
        }
        return $q;
    }
    public function student(int $id, int $actor): array
    {
        $fields = $this->owner($actor) ? 's.*' : 's.id,s.code,s.full_name,s.birth_date,s.school_name,s.grade,s.started_on,s.status';
        $row = $this->studentQuery($actor)->select($fields)->where('s.id', $id)->get()->getRowArray();
        if (! $row) { throw PageNotFoundException::forPageNotFound(); }
        return $row;
    }
    public function classroom(int $id, int $actor): array
    {
        $row = $this->classQuery($actor)->where('c.id', $id)->get()->getRowArray();
        if (! $row) { throw PageNotFoundException::forPageNotFound(); }
        if (! $this->owner($actor)) { unset($row['notes']); }
        return $row;
    }
}
