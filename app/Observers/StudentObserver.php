<?php

namespace App\Observers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StudentObserver
{
    /**
     * Handle the Student "created" event.
     */
    public function created(Student $student): void
    {
        if (empty($student->email)) {
            return;
        }

        Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);

        $user = User::create([
            'name' => $student->name,
            'email' => $student->email,
            'password' => Hash::make($student->nisn),
        ]);

        $user->assignRole('student');

        $student->updateQuietly(['user_id' => $user->id]);
    }

    /**
     * Handle the Student "updated" event.
     */
    public function updated(Student $student): void
    {
        if (! $student->user) {
            return;
        }

        $updates = [
            'name' => $student->name,
            'email' => $student->email,
        ];

        if ($student->wasChanged('nisn') && filled($student->nisn)) {
            $updates['password'] = Hash::make($student->nisn);
        }

        $student->user->update($updates);
    }

    /**
     * Handle the Student "deleted" event.
     */
    public function deleted(Student $student): void
    {
        $student->user?->delete();
    }

    /**
     * Handle the Student "restored" event.
     */
    public function restored(Student $student): void
    {
        //
    }

    /**
     * Handle the Student "force deleted" event.
     */
    public function forceDeleted(Student $student): void
    {
        //
    }
}
