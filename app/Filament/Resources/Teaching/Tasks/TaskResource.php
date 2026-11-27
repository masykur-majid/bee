<?php

namespace App\Filament\Resources\Teaching\Tasks;

use App\Filament\Resources\Teaching\Tasks\Pages\CreateTask;
use App\Filament\Resources\Teaching\Tasks\Pages\EditTask;
use App\Filament\Resources\Teaching\Tasks\Pages\ListTasks;
use App\Filament\Resources\Teaching\Tasks\Pages\ViewTask;
use App\Filament\Resources\Teaching\Tasks\Schemas\TaskForm;
use App\Filament\Resources\Teaching\Tasks\Schemas\TaskInfolist;
use App\Filament\Resources\Teaching\Tasks\Tables\TasksTable;
use App\Models\Task;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Speaking Assessment';
    
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return TaskForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TaskInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TasksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }
}
