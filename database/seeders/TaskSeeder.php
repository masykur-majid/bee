<?php

namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tasks = [
            ['task_alias' => 'monologue',     'task_name' => 'Monologue / Self-introduction', 'task_objective' => '-'],
            ['task_alias' => 'story',         'task_name' => 'Storytelling / Retelling',      'task_objective' => '-'],
            ['task_alias' => 'roleplay',      'task_name' => 'Role-play / Dialogue',          'task_objective' => '-'],
            ['task_alias' => 'interview',     'task_name' => 'Interview Simulation',           'task_objective' => '-'],
            ['task_alias' => 'presentation',  'task_name' => 'Presentation / Topic Talk',     'task_objective' => '-'],
        ];

        foreach ($tasks as $task) {
            Task::create($task);
        }
    }
}
