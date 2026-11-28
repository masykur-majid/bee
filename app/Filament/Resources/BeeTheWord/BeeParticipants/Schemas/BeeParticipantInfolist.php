<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BeeParticipantInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('student_id')
                    ->numeric(),
                TextEntry::make('nickname')
                    ->placeholder('-'),
                TextEntry::make('edition_year')
                    ->numeric(),
                TextEntry::make('stage_number')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('score')
                    ->numeric(),
                TextEntry::make('stage_status'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
