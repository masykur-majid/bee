<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeachingLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date('d M Y')->sortable(),
                TextColumn::make('classgroup.class_name')->label('Class')->searchable(),
                TextColumn::make('subject.name')->label('Subject'),
                TextColumn::make('objective')->limit(50),
                TextColumn::make('attendances_count')
                    ->counts(['attendances' => fn ($query) => $query->where('status', '!=', 'present')])
                    ->label('Not present'),
            ])
            ->defaultSort('date', 'desc')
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
