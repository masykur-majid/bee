<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingLog extends Model
{
    protected $fillable = [
        'date', 'class_group_id', 'subject_id',
        'objective', 'activity', 'reflection', 'homework',
    ];

    protected $casts = ['date' => 'date'];

    public function classgroup() { return $this->belongsTo(ClassGroup::class, 'class_group_id'); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }

    // The whole class as rows: saved statuses laid over the Present default
    public function attendanceRows(): array
    {
        if (! $this->class_group_id) {
            return [];
        }

        $saved = $this->exists ? $this->attendances->keyBy('student_id') : collect();

        return Student::query()
            ->where('class_group_id', $this->class_group_id)
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn (Student $student) => [
                'student_id' => $student->id,
                'name' => $student->name,
                'status' => $saved->get($student->id)?->status ?? 'present',
                'note' => $saved->get($student->id)?->note,
            ])
            ->all();
    }

    // Saves the rows from the roster table; students of other classes are ignored
    public function saveAttendances(array $rows): void
    {
        $classStudentIds = Student::where('class_group_id', '=', $this->class_group_id)->pluck('id');

        foreach ($rows as $row) {
            if (! $classStudentIds->contains($row['student_id'] ?? null)) {
                continue;
            }

            abort_unless(array_key_exists($row['status'] ?? '', Attendance::STATUSES), 422);

            $this->attendances()->updateOrCreate(
                ['student_id' => $row['student_id']],
                ['status' => $row['status'], 'note' => ($row['note'] ?? null) ?: null],
            );
        }
    }
}
