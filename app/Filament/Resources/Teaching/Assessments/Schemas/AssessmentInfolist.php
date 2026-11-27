<?php

namespace App\Filament\Resources\Teaching\Assessments\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AssessmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('student_id')
                    ->numeric(),
                TextEntry::make('task_id')
                    ->numeric(),
                TextEntry::make('semester_id')
                    ->numeric(),
                TextEntry::make('assessed_date')
                    ->date(),
                TextEntry::make('total_checked')
                    ->numeric(),
                TextEntry::make('total_criteria')
                    ->numeric(),
                TextEntry::make('score')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
