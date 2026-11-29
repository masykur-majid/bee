<?php

namespace App\Filament\Pages;

use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\Student;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Livewire\Attributes\Computed;
use UnitEnum;

class StudentAssessments extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Teaching';

    protected static ?string $navigationLabel = 'Daftar Penilaian';

    protected static ?string $title = 'Penilaian Listening & Speaking';
    
    protected string $view = 'filament.pages.student-assessments';

    #[Computed]
    public function assessments()
    {
        //dapatkan profil user yang login
        $user = auth()->user();
        
        //cek user admin atau bukan 
        $isAdmin = $user?->hasRole('super_admin');

        $studentClassGroupId = $isAdmin ? null : Student::where('user_id', $user?->id)->value('class_group_id');

        if(! $isAdmin && ! $studentClassGroupId){
            return collect();
        }

        return Assessment::where('is_active', true)
            ->when(! $isAdmin, function ($query) use ($studentClassGroupId){
                $query->whereHas('classGroups', fn($q) => $q->where('class_groups.id', $studentClassGroupId))
                        ->where('starts_at', '<=', now())
                        ->where('ends_at', '>=', now());
            })
            ->withCount('questions')
            ->latest()
            ->get();
    }

    #[Computed]
    public function completedAssessmentIds(): array
    {
        $userId = auth()->id();

        if (! $userId) {
            return [];
        }

        return AssessmentCompletion::where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->pluck('assessment_id')
            ->all();
    }
}