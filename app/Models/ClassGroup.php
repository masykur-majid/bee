<?php

namespace App\Models;

use App\Models\Assessment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Guarded('id')]
class ClassGroup extends Model
{
    /** @use HasFactory<\Database\Factories\ClassGroupFactory> */
    use HasFactory;

    public function students()
	{
		return $this->hasMany(Student::class);
	}

    public function assessments(): BelongsToMany
    {
        return $this->belongsToMany(Assessment::class);
    }

}
