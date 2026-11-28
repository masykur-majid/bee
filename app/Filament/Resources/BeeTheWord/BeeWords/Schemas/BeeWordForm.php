<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BeeWordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('word')
                    ->required(),
                TextInput::make('ipa_uk'),
                TextInput::make('ipa_us'),
                TextInput::make('edition_year')
                    ->required()
                    ->numeric(),
                TextInput::make('bee_code')
                    ->required(),
                TextInput::make('part_of_speech'),
                Textarea::make('definition')
                    ->columnSpanFull(),
                Textarea::make('example_sentence')
                    ->columnSpanFull(),
                TextInput::make('audio_url')
                    ->url(),
                Toggle::make('is_used')
                    ->required(),
                Toggle::make('is_public_practice')
                    ->required(),
            ]);
    }
}
