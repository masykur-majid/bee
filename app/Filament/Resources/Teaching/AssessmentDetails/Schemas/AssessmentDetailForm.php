<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AssessmentDetailForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('assessment_id')
                    ->required()
                    ->numeric(),
                TextInput::make('criteria_id')
                    ->numeric(),
                Toggle::make('is_checked')
                    ->required(),
                Textarea::make('notes')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
