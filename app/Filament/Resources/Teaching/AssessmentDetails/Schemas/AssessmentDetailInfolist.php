<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AssessmentDetailInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('assessment_id')
                    ->numeric(),
                TextEntry::make('criteria_id')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('is_checked')
                    ->boolean(),
                TextEntry::make('notes')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
