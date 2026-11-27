<?php

namespace App\Filament\Resources\Teaching\Criterias\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CriteriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('task_id')
                    ->relationship('task', 'task_name'),
                TextInput::make('criterion')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
