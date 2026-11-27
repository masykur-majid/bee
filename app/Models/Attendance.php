<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const STATUSES = [
        'present' => 'Present',
        'sick' => 'Sick',
        'permitted' => 'Permitted',
        'unexcused' => 'Unexcused',
    ];

    protected $fillable = ['teaching_log_id', 'student_id', 'status', 'note'];

    public function teachingLog() { return $this->belongsTo(TeachingLog::class); }
    public function student() { return $this->belongsTo(Student::class); }
}
