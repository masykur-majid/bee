<?php

namespace App\Models;

use App\Enums\StudentStatus;
use App\Observers\StudentObserver;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
#[ObservedBy(StudentObserver::class)]
class Student extends Model
{
    /** @use HasFactory<\Database\Factories\StudentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
        ];
    }

    public function classGroup()
	{
		return $this->belongsTo(ClassGroup::class, 'class_group_id');
	}

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
