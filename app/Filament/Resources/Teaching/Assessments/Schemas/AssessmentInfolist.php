<?php

namespace App\Filament\Resources\Teaching\Assessments\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ToggleColumn;

class AssessmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(fn($record) => $record?->title)
                    ->columns(4)
                    ->schema([
                        TextEntry::make('duration_minutes')
                            ->label('duration')
                            ->numeric(),
                        TextEntry::make('starts_at')
                            ->label('Available From')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('ends_at')
                            ->label('Available Until')
                            ->dateTime()
                            ->placeholder('-'),
                        
                        TextEntry::make('is_active')
                            ->label('Assessment Status')
                            ->badge()
                            ->formatStateUsing(fn($state) => $state ? 'Open' : 'Close')
                            ->color(fn($state) => $state ? 'success' : 'danger')
                            ->icon(fn($state) => $state ? Heroicon::Check : Heroicon::XMark)
                    ]),
            ]);
    }
}
