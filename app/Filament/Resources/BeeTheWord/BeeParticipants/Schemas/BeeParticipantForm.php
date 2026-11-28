<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BeeParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('student_id')
                    ->required()
                    ->numeric(),
                TextInput::make('nickname'),
                TextInput::make('edition_year')
                    ->required()
                    ->numeric(),
                TextInput::make('stage_number')
                    ->numeric(),
                TextInput::make('score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('stage_status')
                    ->required()
                    ->default('waiting'),
            ]);
    }
}
