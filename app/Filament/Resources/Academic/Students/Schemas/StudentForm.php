<?php

namespace App\Filament\Resources\Academic\Students\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                
                TextInput::make('nisn'),
                TextInput::make('nis'),
                TextInput::make('name')
                    ->required(),
                Select::make('class_group_id')
                    ->relationship('class_group', 'class_name'),
            ]);
    }
}
