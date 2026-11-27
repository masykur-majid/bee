<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    protected $fillable = ['teaching_log_id', 'student_id', 'status', 'note'];

    public function teachingLog() { 
        return $this->belongsTo(TeachingLog::class); 
    }
    
    public function student() { 
        return $this->belongsTo(Student::class); 
    }
}
