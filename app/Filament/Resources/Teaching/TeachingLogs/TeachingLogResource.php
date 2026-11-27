<?php

namespace App\Filament\Resources\Teaching\TeachingLogs;

use App\Filament\Resources\Teaching\TeachingLogs\Pages\CreateTeachingLog;
use App\Filament\Resources\Teaching\TeachingLogs\Pages\EditTeachingLog;
use App\Filament\Resources\Teaching\TeachingLogs\Pages\ListTeachingLogs;
use App\Filament\Resources\Teaching\TeachingLogs\Pages\ViewTeachingLog;
use App\Filament\Resources\Teaching\TeachingLogs\Schemas\TeachingLogForm;
use App\Filament\Resources\Teaching\TeachingLogs\Schemas\TeachingLogInfolist;
use App\Filament\Resources\Teaching\TeachingLogs\Tables\TeachingLogsTable;
use App\Models\TeachingLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TeachingLogResource extends Resource
{
    protected static ?string $model = TeachingLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Teaching Log';

    public static function form(Schema $schema): Schema
    {
        return TeachingLogForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TeachingLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeachingLogsTable::configure($table);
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
            'index' => ListTeachingLogs::route('/'),
            'create' => CreateTeachingLog::route('/create'),
            'view' => ViewTeachingLog::route('/{record}'),
            'edit' => EditTeachingLog::route('/{record}/edit'),
        ];
    }
}
