<?php

namespace Database\Seeders;

use App\Models\Criteria;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CriteriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $universal = [
            'Speaks clearly enough to be understood by the listener',
            'Maintains appropriate volume and pace throughout',
            'Uses vocabulary relevant and appropriate to the topic',
            'Completes the full assigned task without stopping early',
            'Demonstrates confidence — minimal freezing or reading verbatim',
            'Uses correct basic grammar (subject-verb agreement, tenses)',
            'Speaks for an appropriate length of time for the task',
        ];

        foreach ($universal as $i => $text) {
            Criteria::create(['task_id' => null, 'criterion' => $text]);
        }
    }
}
