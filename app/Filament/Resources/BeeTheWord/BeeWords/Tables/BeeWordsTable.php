<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BeeWordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('word')
                    ->searchable(),
                TextColumn::make('ipa_uk')
                    ->searchable(),
                TextColumn::make('ipa_us')
                    ->searchable(),
                TextColumn::make('edition_year')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('bee_code')
                    ->searchable(),
                TextColumn::make('part_of_speech')
                    ->searchable(),
                TextColumn::make('audio_url')
                    ->searchable(),
                IconColumn::make('is_used')
                    ->boolean(),
                IconColumn::make('is_public_practice')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
