<?php

namespace App\Filament\Resources\Teaching\Tasks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'align-top-table'])
            ->columns([
                TextColumn::make('task_type.name')
                    ->searchable()
                    ->verticallyAlignStart(),
                TextColumn::make('task_name')
                    ->searchable()
                    ->verticallyAlignStart(),
                TextColumn::make('task_objective')
                    ->searchable()
                    ->wrap()
                    ->verticallyAlignStart(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->verticallyAlignStart(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->verticallyAlignStart(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->verticallyAlignStart(),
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
