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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Guarded('id')]
class Assessment extends Model
{
    /** @use HasFactory<\Database\Factories\AssessmentFactory> */
    use HasFactory;

    protected $casts = ['is_active' => 'boolean',];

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
        return $this->hasMany(AssessmentQuestion::class)
                    ->whereNull('assessment_section_id')
                    ->orderBy('order_num');;
    }

    public function completions(): HasMany
    {
        return $this->hasMany(AssessmentCompletion::class);
    }

    public function allQuestions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class);
    }

    public function assessmentQuestions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(AssessmentSection::class)
            ->orderBy('order_num');
    }

    public function submissions(): HasManyThrough
    {
        return $this->hasManyThrough(
            AssessmentSubmission::class,
            AssessmentQuestion::class,
            'assessment_id',                //FK di assessment_questions
            'assessment_question_id',       //FK di assessment_submission
            'id',                           //local key di assessments
            'id'                            //local key di assessment_questions
        );
    }
    
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class,'school_subject', 'id');
    }
    //query untuk ngambil semua siswa yang di-assign assessment berdasarkan kelas mereka
    public function assignedStudent(): Builder{
        $classGroupId = $this->classGroups()?->pluck('class_groups.id');

        return Student::query()->whereIn('class_group_id', $classGroupId)->with('classGroup');
    }
}
