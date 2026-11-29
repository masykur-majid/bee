<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WordBenchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('word')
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
                TextInput::make('audio_path'),
                TextInput::make('syllables'),
                Textarea::make('origin')
                    ->columnSpanFull(),
            ]);
    }
}
