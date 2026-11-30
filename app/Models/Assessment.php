<?php

namespace App\Models;

use App\Enums\SchoolSubject;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\ClassGroup;
use App\Models\Student;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded('id')]
class Assessment extends Model
{
    /** @use HasFactory<\Database\Factories\AssessmentFactory> */
    use HasFactory;

    protected $casts = ['is_active' => 'boolean', 'school_subject' => SchoolSubject::class,];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('order_num');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(AssessmentCompletion::class);
    }

    //query untuk ngambil semua siswa yang di-assign assessment berdasarkan kelas mereka
    public function assignedStudent(): Builder{
        $classGroupId = $this->classGroups()?->pluck('class_groups.id');

        return Student::query()->whereIn('class_group_id', $classGroupId)->with('classGroup');
    }
}
