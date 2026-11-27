<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class TeachingLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('date')
                    ->date(),
                TextEntry::make('class_group_id')
                    ->numeric(),
                TextEntry::make('subject_id')
                    ->numeric(),
                TextEntry::make('objective')
                    ->columnSpanFull(),
                TextEntry::make('activity')
                    ->columnSpanFull(),
                TextEntry::make('reflection')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('homework')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
