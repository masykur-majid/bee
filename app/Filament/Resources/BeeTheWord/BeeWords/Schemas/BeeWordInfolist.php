<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BeeWordInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('word'),
                TextEntry::make('ipa_uk')
                    ->placeholder('-'),
                TextEntry::make('ipa_us')
                    ->placeholder('-'),
                TextEntry::make('edition_year')
                    ->numeric(),
                TextEntry::make('bee_code'),
                TextEntry::make('part_of_speech')
                    ->placeholder('-'),
                TextEntry::make('definition')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('example_sentence')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('audio_url')
                    ->placeholder('-'),
                IconEntry::make('is_used')
                    ->boolean(),
                IconEntry::make('is_public_practice')
                    ->boolean(),
            ]);
    }
}
