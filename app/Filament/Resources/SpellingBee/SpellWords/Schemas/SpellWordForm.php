<?php

namespace App\Filament\Resources\SpellingBee\SpellWords\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SpellWordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('term')
                    ->required(),
                TextInput::make('difficulty')
                    ->required()
                    ->default('beginner'),
                TextInput::make('part_of_speech'),
                Textarea::make('definition')
                    ->columnSpanFull(),
                Textarea::make('example_sentence')
                    ->columnSpanFull(),
                TextInput::make('audio_url')
                    ->url(),
            ]);
    }
}
