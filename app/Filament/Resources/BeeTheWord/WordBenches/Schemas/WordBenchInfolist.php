<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class WordBenchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('word'),
                TextEntry::make('difficulty'),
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
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
