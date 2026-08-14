<?php

namespace Database\Seeders;

use App\Models\TaskType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaskTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tasks = [
            ['name' => 'monologue'],
            ['name' => 'story'],
            ['name' => 'roleplay'],
            ['name' => 'interview'],
            ['name' => 'presentation'],
        ];

        foreach ($tasks as $task) {
            TaskType::create($task);
        }
    }
}
